<?php

class CardImageVersionOperation
{
    public $name;
    public $level;

    public function __construct($name, $level)
    {
        $this->name = $name;
        $this->level = $level;
    }

    /**
     * @param string $comment
     * @return CardImageVersionOperation[]
     */
    public static function fromVersionComment($comment)
    {
        $level = self::extractLevelFromComment($comment);
        $list = array();

        if (CardImageVersion::commentContains($comment, "SILO", false)) {
            $list[] = new CardImageVersionOperation('silo', $level);
        }

        if (CardImageVersion::commentContains($comment, "RT:L")) {
            $list[] = new CardImageVersionOperation('retouched', $level);
        }

        if (CardImageVersion::commentContains($comment, "CX:L")) {
            $list[] = new CardImageVersionOperation('correction', $level);
        }

        if (CardImageVersion::commentContains($comment, "SGN:L")) {
            $list[] = new CardImageVersionOperation('signature', $level);
        }

        if (CardImageVersion::commentContains($comment, "SE:L")) {
            $list[] = new CardImageVersionOperation('special effect', $level);
        }

        return $list;
    }

    protected static function extractLevelFromComment($comment)
    {
        $expCol = explode(":", $comment);

        foreach ($expCol as $expVal) {
            $expVal = trim($expVal);

            if (strlen($expVal) === 2
                && $expVal[0] === 'L'
                && is_numeric($expVal[1])) {
                return (int)$expVal[1];
            }
        }

        return null;
    }
}
