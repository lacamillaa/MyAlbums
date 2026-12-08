<?php
    abstract class Item {
        protected string $itemID;
        protected string $externalURL;
        protected string $img;

        protected function __construct($array) {
            $this->itemID = $array["ItemID"];
            $this->externalURL = $array["ExternalURL"];
            $this->img = $array["Image"] ?? "";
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
        protected string $releaseDatePrecision;
        protected string $albumType;

        public function __construct($array) {
            parent::__construct($array);
            $this->title = $array["Title"];
            $this->releaseDate = $array["ReleaseDate"];
            $this->releaseDatePrecision = $array["ReleaseFormat"];
            $this->albumType = $array["AlbumType"];
        }

        public function getTitle(): string {
            return $this->title;
        }

        public function getReleaseDate(): string {
            return $this->releaseDate;
        }

        public function getReleaseFormat(): string {
            return $this->releaseDatePrecision;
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
            $format = "";
            switch($this->getReleaseFormat()) {
                case "year":
                    $format = "Y";
                    break;
                case "month":
                    $format = "Y-m";
                    break;
                case "day":
                    $format = "Y-m-d";
                    break;
                default:
                    break;
            }
            $relDate = DateTime::createFromFormat($format, $this->getReleaseDate());
            $result .= " (" . $relDate->format("Y") . ")</h5></div>";
            $result .= "</div>";
            return $result;
        }
    }

    class Song extends Item {
        protected string $title;
        protected int $durationMs;
        protected int $discNumber;
        protected int $trackNumber;

        private static function renderDuration($seconds): string {
            $minutes = (int)($seconds / 60);
            $seconds %= 60;
            $result = str_repeat("0", 2 - strlen((string)$minutes));
            $result .= $minutes . ":";
            $result .= str_repeat("0", 2 - strlen((string)$seconds));
            $result .= $seconds;
            return $result;
        }

        public function __construct($array) {
            parent::__construct($array);
            $this->title = $array["Title"];
            $this->durationMs = $array["DurationMs"];
            $this->discNumber = $array["DiscNumber"];
            $this->trackNumber = $array["TrackNumber"];
        }

        public function getTitle(): string {
            return $this->title;
        }

        public function getDurationMs(): int {
            return $this->durationMs;
        }

        public function getDiscNumber(): int {
            return $this->discNumber;
        }

        public function getTrackNumber(): int {
            return $this->trackNumber;
        }

        #[\Override]
        public function HTML(): string {
            $result = "<div id='" . $this->getID() . "' class='song-view'>";
            $result .= "<div class='track-num'><p>" . $this->getDiscNumber();
            $result .= "." . $this->getTrackNumber() . "</p></div>";
            $result .= "<div class='track-info'><h4>" . $this->getTitle() . "</h4></div>";
            $result .= "<div class='track-duration'><p>";
            $seconds = (int)($this->getDurationMs() / 1000);
            $result .= Song::renderDuration($seconds) . "</p></div></div>";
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
                case "song":
                    return new Song($array);
                default:
                    return null;
            }
        }
    }
?>