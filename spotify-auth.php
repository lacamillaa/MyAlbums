<?php
    require __DIR__ . '/spotify-parsers.php';

    if (!isset($_COOKIE["access_token"])) {
        $ch = curl_init("https://accounts.spotify.com/api/token");
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                "Authorization: Basic " . base64_encode(
                    getenv("CLIENT_ID") . ":" . getenv("CLIENT_SECRET")
                ),
                "Content-Type: application/x-www-form-urlencoded",
            ],
            CURLOPT_POSTFIELDS     => http_build_query(["grant_type" => "client_credentials"]),
        ]);
        $response = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($response === false || $code !== 200) {
            http_response_code(500);
            exit("Fallito tentativo di connessione ai servizi esterni");
        }
        $access_token = json_decode($response, true)["access_token"] ?? "";
        setcookie("access_token", $access_token, [
            "expires"   => time() + 3600,
            "path"      => "/",
            "secure"    => "true",
            "httponly"  => "true"
        ]);
    }

    abstract class APIBaseCaller {
        protected abstract function getEndpoint(): string;

        protected function makeAPICall() {
            $base = "https://api.spotify.com/v1";
            $url = $base . $this->getEndpoint();
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER  => true,
                CURLOPT_HTTPHEADER      => [
                    "Authorization: Bearer " . $_COOKIE["access_token"]
                ],
            ]);
            $response = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($response === false || $code !== 200) {
                http_response_code(500);
                exit("Errore nella connessione ai servizi esterni");
            }
            return json_decode($response, true);
        }
    }

    class TrackCaller extends APIBaseCaller {
        protected string $id;

        public function setId(string $id) {
            $this->id = $id;
        }

        #[\Override]
        protected function getEndpoint(): string {
            return "/tracks/$this->id";
        }

        #[\Override]
        public function makeAPICall() {
            $response = parent::makeAPICall();
            return StaticParser::parse($response);
        }
    }

    class ArtistCaller extends APIBaseCaller {
        protected string $id;

        public function setId(string $id) {
            $this->id = $id;
        }

        #[\Override]
        protected function getEndpoint(): string {
            return "/artists/$this->id";
        }

        #[\Override]
        public function makeAPICall() {
            $response = parent::makeAPICall();
            return StaticParser::parse($response);
        }
    }

    class AlbumCaller extends APIBaseCaller {
        protected string $id;

        public function setId(string $id) {
            $this->id = $id;
        }

        #[\Override]
        protected function getEndpoint(): string {
            return "/albums/$this->id";
        }

        #[\Override]
        public function makeAPICall() {
            $response = parent::makeAPICall();
            return StaticParser::parse($response);
        }
    }

    abstract class ListCaller extends APIBaseCaller {
        protected int $limit = 20;
        protected int $offset = 0;
        protected array $params = [];

        private static function buildCaller($type, $limit, $offset, $params): ListCaller {
            switch($type) {
                case "album_tracks":
                    return new AlbumTracksCaller($limit, $offset, $params);
                case "artist_albums":
                    return new ArtistAlbumsCaller($limit, $offset, $params);
                case "query_search":
                    return new QuerySearchCaller($limit, $offset, $params);
            }
        }

        public static function pageCalls($type, $limit, $offset, $params) {
            $caller = ListCaller::buildCaller($type, $limit, $offset, $params);
            $pages = [];
            $page_idx = 1;
            $result = [];
            do {
                $result = $caller->makeAPICall();
                $pages[] = [
                    "PageIdx"   => $page_idx,
                    "Page"      => $result
                ];
                $caller = $caller->getNextCaller();
                $page_idx++;
            }
            while ($caller->getOffset() <= $result["Total"]
                && (!isset($params["max_pages"]) || $page_idx <= $params["max_pages"]));
            return [
                "TotalPages"    => $page_idx - 1,
                "CallerType"    => $caller->getType(),
                "Pages"         => $pages,
            ];
        }

        protected function __construct($limit, $offset, $params) {
            $this->limit = $limit;
            $this->offset = $offset;
            $this->params = $params;
        }

        public function getLimit() {
            return $this->limit;
        }

        public function getOffset() {
            return $this->offset;
        }

        public function getParams() {
            return $this->params;
        }

        protected function getQString() {
            return "?limit=$this->limit&offset=$this->offset";
        }

        #[\Override]
        public function makeAPICall() {
            return parent::makeAPICall();
        }

        public function getNextCaller() {
            return ListCaller::buildCaller($this->getType(), 
            $this->limit, $this->offset + $this->limit, $this->params);
        }

        protected abstract function getType(): string;
    }

    class AlbumTracksCaller extends ListCaller {
        protected string $id;

        #[\Override]
        protected function __construct($limit, $offset, $params) {
            parent::__construct($limit, $offset, $params);
            $this->id = $params["id"] ?? "";
        }

        #[\Override]
        protected function getEndpoint(): string {
            return "/albums/$this->id/tracks" . parent::getQString();
        }

        #[\Override]
        public function makeAPICall() {
            $response = parent::makeAPICall();
            $tracks = [];
            foreach ($response["items"] as $item) {
                $tracks[] = StaticParser::parse($item);
            };
            return [
                "AlbumID"   => $this->id,
                "Total"     => $response["total"],
                "Tracks"    => $tracks
            ];
        }

        #[\Override]
        protected function getType(): string {
            return "album_tracks";
        }
    }

    class ArtistAlbumsCaller extends ListCaller {
        protected string $id;
        protected array $included = [];

        #[\Override]
        protected function __construct($limit, $offset, $params) {
            parent::__construct($limit, $offset, $params);
            $this->id = $params["id"] ?? "";
            $this->included = $params["included"] ?? ["album"];
        }

        public function setIncluded($included_arr) {
            $this->included = $included_arr;
        }

        #[\Override]
        protected function getEndpoint(): string {
            $result = "/artists/$this->id/albums" . parent::getQString();
            $result = "&include_groups=" . implode(",", $this->included);
            return $result;
        }

        #[\Override]
        public function makeAPICall() {
            $response = parent::makeAPICall();
            $albums = [];
            foreach ($response["items"] as $item) {
                $albums[] = StaticParser::parse($item);
            }
            return [
                "ArtistID"  => $this->id,
                "Total"     => $response["total"],
                "Albums"    => $albums
            ];
        }

        #[\Override]
        protected function getType(): string {
            return "artist_albums";
        }
    }

    class QuerySearchCaller extends ListCaller {
        protected string $query;
        protected array $types;
        
        #[\Override]
        protected function __construct($limit, $offset, $params) {
            parent::__construct($limit, $offset, $params);
            $this->query = $params["query"] ?? "";
            $this->types = $params["types"] ?? ["albums"];
        }

        #[\Override]
        protected function getEndpoint(): string {
            return "/search" . parent::getQString()
                . "&query=" . urlencode($this->query)
                . "&type=" . implode(",", $this->types);
        }

        #[\Override]
        public function makeAPICall() {
            $response = parent::makeAPICall();
            $result = [];
            $sum = 0;
            foreach ($this->types as $type_req) {
                $ptr = $response[$type_req . "s"]["items"];
                $results = [];
                foreach($ptr as $item) {
                    $results[] = StaticParser::parse($item);
                }
                $sum += $response[$type_req . "s"]["total"];
                $result[$type_req] = [
                    "Total"         => $response[$type_req . "s"]["total"],
                    "Results"       => $results
                ];
            }
            return [
                "Total"     => $sum,
                "Result"    => $result
            ];
        }

        #[\Override]
        protected function getType(): string {
            return "query_search";
        }
    }
?>