<?php
    abstract class PageDisplayer {
        private static function getDisplayer($type, $params) {
            switch($type) {
                case "album_tracks":
                    return new AlbumTracksDisplayer($params);
                case "query_search":
                    return new QueryResultListDisplayer($params);
                default:
                    return null;
            }
        }

        public static function pageDisplay(array $pages, array $params = [], int $current = 1) {
            $nPages = $pages["TotalPages"];
            $action = htmlspecialchars($_SERVER["PHP_SELF"]);
            $result = "<div class='view-list' id='view-items'>";
            $page = $pages["Pages"][$current - 1]["Page"]; 
            $result .= PageDisplayer::getDisplayer(
                $pages["CallerType"], $params
            )->pageDisplayInner($page);
            $result .= "</div>";
            $result .= "<div class='page-selector'>";
            $result .= "<form method='get' action='$action'>";
            foreach ($params as $key => $value) {
                $result .= "<input type='hidden' name='$key' value='";
                $result .= (is_array($value) ? implode(",",$value) : $value) . "'>";
            }
            for ($pg = 1; $pg <= $nPages; $pg++) {
                $result .= "<button type='submit' class='page-button" 
                . ($pg == $current ? " selected'" : "'")
                . "name='page' value='$pg'><p>$pg</p></button>";
            }
            $result .= "</form></div>";
            return $result;
        }

        public abstract function pageDisplayInner($page) : string;
    }

    class AlbumTracksDisplayer {
        protected string $albumId;

        public function __construct($params) {
            $this->albumId = $params["id"] ?? "";
        }

        #[\Override]
        public function pageDisplayInner($page): string {
            $tracks = $page["Tracks"];
            $result = "";
            foreach ($tracks as $track) {
                $song = ItemConstructor::buildItem($track);
                $result .= $song->HTML(["view" => "album"]);
            }
            return $result;
        }
    }

    class QueryResultListDisplayer {
        protected array $categories;

        public function __construct($params) {
            $this->categories = $params["categories"] ?? [];
        }

        #[\Override]
        public function pageDisplayInner($page): string {
            $translate = [
                "album"     => "Album",
                "track"     => "Brani",
                "artist"    => "Artisti"       
            ];
            $list = $page["Result"];
            $result = "";
            foreach ($this->categories as $category) {
                $result .= "<h3>" . $translate[$category] . "</h3>"; 
                $results = $list[$category]["Results"];
                foreach ($results as $item) {
                    $i = ItemConstructor::buildItem($item);
                    $result .= $i->HTML(["view" => "search"]);
                }
            }
            return $result;
        }
    }
?>