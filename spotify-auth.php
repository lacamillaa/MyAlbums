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
            exit("Errore nella connessione ai servizi esterni");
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

        private static function buildCaller($type, $limit, $params): ListCaller {
            switch($type) {
                case "album_tracks":
                    return new AlbumTracksCaller($limit, 0);
                case "artist_albums":
                    $caller = new ArtistAlbumsCaller($limit, 0);
                    $caller->setIncluded($params["included"] ?? ["album"]);
                    return $caller;
            }
        }

        public static function pageCalls($type, $limit, $id, $params) {
            $caller = ListCaller::buildCaller($type, $limit, $params);
            $caller->setId($id);
            $pages = [];
            $page_idx = 1;
            $result = [];
            do {
                $result = $caller->makeAPICall();
                $pages[] = [
                    "page_idx"  => $page_idx,
                    "result"    => $result
                ];
                $caller = $caller->getNextCaller();
                $page_idx++;
            }
            while ($caller->getOffset() <= $result["Total"]);
            return $pages;
        }

        protected function __construct($limit, $offset) {
            $this->limit = $limit;
            $this->offset = $offset;
        }

        protected function getOffset() {
            return $this->offset;
        }

        public function setLimit($limit) {
            $this->limit = $limit;
        }

        public function setOffset($offset) {
            $this->offset = $offset;
        }

        public function getQString() {
            return "?limit=$this->limit&offset=$this->offset";
        }

        #[\Override]
        public function makeAPICall() {
            return parent::makeAPICall();
        }

        public function getPreviousCaller() {
            $this->offset = $this->offset - $this->limit;
            if ($this->offset < 0) {
                return null;
            }
            return $this;
        }

        public function getNextCaller() {
            $this->offset = $this->offset + $this->limit;
            return $this;
        }
    }

    class AlbumTracksCaller extends ListCaller {
        protected string $id;

        public function setId($id) {
            $this->id = $id;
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
    }

    class ArtistAlbumsCaller extends ListCaller {
        protected string $id;
        protected array $included = [];

        public function setId($id) {
            $this->id = $id;
        }

        public function setIncluded($included_arr) {
            $this->included = $included_arr;
        }

        #[\Override]
        protected function getEndpoint(): string {
            $result = "/artists/$this->id/albums?include_groups=";
            $result .= implode(",", $this->included);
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
    }
?>