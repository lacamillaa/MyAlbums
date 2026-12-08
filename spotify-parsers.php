<?php
    abstract class ItemParser {
        public abstract function parseJSON($json_obj);
    }

    class AlbumParser extends ItemParser {
        #[\Override]
        public function parseJSON($json_obj) {
            $artistArray = [];
            foreach ($json_obj["artists"] as $artist) {
                $artistArray[] = $artist["id"];
            }
            return [
                "AlbumType"     => $json_obj["album_type"],
                "TotalTracks"   => $json_obj["total_tracks"],
                "ExternalURL"   => $json_obj["external_urls"]["spotify"] ?? "",
                "ItemID"        => $json_obj["id"],
                "ReleaseDate"   => $json_obj["release_date"],
                "ReleaseFormat" => $json_obj["release_date_precision"] ?? "year",
                "Title"         => $json_obj["name"],
                "Image"         => $json_obj["images"][0]["url"] ?? "",
                "Artists"       => $artistArray,
                "ItemType"      => "album"
            ];
        }
    }

    class ArtistParser extends ItemParser {
        #[\Override]
        public function parseJSON($json_obj) {
            return [
                "ItemID"        => $json_obj["id"],
                "ArtistName"    => $json_obj["name"],
                "Image"         => $json_obj["images"][0]["url"] ?? "",
                "ExternalURL"   => $json_obj["external_urls"]["spotify"] ?? "",
                "ItemType"      => "artist"
            ];
        }
    }

    class TrackParser extends ItemParser {
        #[\Override]
        public function parseJSON($json_obj) {
            return [
                "DiscNumber"    => $json_obj["disc_number"],
                "TrackNumber"   => $json_obj["track_number"],
                "DurationMs"    => $json_obj["duration_ms"],
                "ItemID"        => $json_obj["id"],
                "Title"         => $json_obj["name"],
                "ExternalURL"   => $json_obj["external_urls"]["spotify"] ?? "",
                "ItemType"      => "song",
            ];
        }
    }

    class StaticParser {
        private static function getParser($json_obj): ItemParser {
            switch ($json_obj["type"]) {
                case "album":
                    return new AlbumParser();
                case "artist":
                    return new ArtistParser();
                case "track":
                    return new TrackParser();
            }
        }

        public static function parse($json_obj) {
            $parser = StaticParser::getParser($json_obj);
            return $parser->parseJSON($json_obj);
        }
    }
?>