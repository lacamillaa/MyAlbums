<?php
    abstract class Item {
        protected string $itemID;
        protected string $externalURL;
        protected string $img;

        protected function __construct($array) {
            $this->itemID = $array["ItemID"];
            $this->externalURL = $array["ExternalURL"];
            $this->img = $array["Image"];
        }

        abstract public function HTML(): string;

        public function getID(): string {
            return $this->itemID;
        }

        public function getURL(): string {
            return $this->externalURL;
        }

        public function getImage(): string {
            return $this->img;
        }
    }

    class Artist extends Item {
        protected string $name;

        public function __construct($array) {
            parent::__construct($array);
            $this->name = $array["ArtistName"];
        }

        public function getName(): string {
            return $this->name;
        }

        #[\Override]
        public function HTML(): string {
            $result = "<div id='" . $this->getID() . "' class='artist-view'>";
            $result .= "<img src='" . $this->getImage() . "'>";
            $result .= "<div><h4>" . $this->getName() . "</h4></div>";
            $result .= "</div>";
            return $result;
        }
    }

    class Album extends Item {
        protected string $title;
        protected string $releaseDate;
        protected string $albumType;

        public function __construct($array) {
            parent::__construct($array);
            $this->title = $array["Title"];
            $this->releaseDate = $array["ReleaseDate"];
            $this->albumType = $array["AlbumType"];
        }

        public function getTitle(): string {
            return $this->title;
        }

        public function getReleaseDate(): string {
            return $this->releaseDate;
        }

        public function getAlbumType(): string {
            return $this->albumType;
        }

        #[\Override]
        public function HTML(): string {
            $translate = array("album" => "album",
                "single" => "singolo",
                "compilation" => "compilazione"
            );
            $result = "<div id='" . $this->getID() . "' class='album-view'>";
            $result .= "<img src='" . $this->getImage() . "'>";
            $result .= "<div><h4>" . $this->getTitle() . "</h4>";
            $result .= "<h5>" . $translate[$this->getAlbumType()];
            $relDate = DateTime::createFromFormat("Y-m-d", $this->getReleaseDate());
            $result .= " (" . $relDate->format("Y") . ")</h5></div>";
            $result .= "</div>";
            return $result;
        }
    }

    class ItemConstructor {
        public static function buildItem($array): Item {
            switch($array["ItemType"]) {
                case "artist":
                    return new Artist($array);
                case "album":
                    return new Album($array);
                default:
                    return false;
            }
        }
    }
?>