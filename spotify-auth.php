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
        abstract function getEndpoint(): string;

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
        private string $id;

        public function setId(string $id) {
            $this->id = $id;
        }

        #[\Override]
        private function getEndpoint(): string {
            return "/tracks/$this->id";
        }

        #[\Override]
        public function makeAPICall() {
            $response = parent::makeAPICall();
            $result = [
                "DiscNumber"    => $response["disc_number"],
                "DurationMs"    => $response["duration_ms"],
                "ItemID"        => $response["id"],
                "Title"         => $response["name"],
                "ExternalURL"   => $response["external_urls"]["spotify"] ?? ""
            ];
            return $result;
        }
    }

    class ArtistCaller extends APIBaseCaller {
        private string $id;

        public function setId(string $id) {
            $this->id = $id;
        }

        #[\Override]
        private function getEndpoint(): string {
            return "/artists/$this->id";
        }

        #[\Override]
        public function makeAPICall() {
            $response = parent::makeAPICall();
            return StaticParser::parse($response);
        }
    }

    class AlbumCaller extends APIBaseCaller {
        private string $id;

        public function setId(string $id) {
            $this->id = $id;
        }

        #[\Override]
        private function getEndpoint(): string {
            return "/albums/$this->id";
        }

        #[\Override]
        public function makeAPICall() {
            $response = parent::makeAPICall();
            return StaticParser::parse($response);
        }
    }

    class AlbumTracksCaller extends APIBaseCaller {
        private string $id;

    }
?>