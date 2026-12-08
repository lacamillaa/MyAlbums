<?php
    abstract class PageDisplayer {
        private static function getDisplayer($type, $params) {
            switch($type) {
                case "query_search":
                    return new QueryResultListDisplayer($params);
                default:
                    return null;
            }
        }

        public static function pageDisplay(array $pages, string $q, array $categories = [], int $current = 1) {
            $nPages = $pages["TotalPages"];
            $action = htmlspecialchars($_SERVER["PHP_SELF"]);
            $qEsc   = htmlspecialchars($q);
            $result = "<div class='view-list' id='view-items'>";
            $page = $pages["Pages"][$current - 1]["Page"]; 
            $result .= PageDisplayer::getDisplayer($pages["CallerType"], [
                "categories" => $categories
            ])->pageDisplayInner($page);
            $result .= "</div>";
            $result .= "<div class='page-selector'>";
            $result .= "<form method='get' action='$action'>";
            $result .= "<input type='hidden' name='q' value='$qEsc'>";
            for ($page = 1; $page <= $nPages; $page++) {
                $result .= "<button type='submit' class='page-button" 
                . ($page == $current ? " selected'" : "'")
                . "name='page' value='$page'><p>$page</p></button>";
            }
            $result .= "</form></div>";
            echo $result;
        }

        public abstract function pageDisplayInner($page) : string;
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
                    $result .= $i->HTML();
                }
            }
            return $result;
        }
    }
?>