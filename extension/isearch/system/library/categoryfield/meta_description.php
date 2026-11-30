<?php

namespace ISenseLabs\Library\iSearch\CategoryField;

use ISenseLabs\Library\iSearch\Library;

class Meta_Description extends Library
{
    public function select($is_multilingual = false, $separator = '|') {
        if ($is_multilingual) {
            return $this->query()
                ->select("GROUP_CONCAT(DISTINCT LOWER(s_cd.meta_description) SEPARATOR '" . $separator . "')")
                ->from("category_description", "s_cd")
                ->where("s_cd.category_id = c.category_id")
                ->group_by("c.category_id");
        } else {
            return $this->selectSortByMatch($this->config->get('config_language_id'), $separator);
        }
    }

    public function where($word) {
        return $this->query()->like("pd.meta_description", "%" . $this->db->escape($word) . "%");
    }

    public function join($is_multilingual = false) {
        return "";
    }

    public function selectSortByMatch($language_id, $separator = '|') {
        return $this->query()
            ->select("GROUP_CONCAT(DISTINCT LOWER(s_cd.meta_description) SEPARATOR '" . $separator . "')")
            ->from("category_description", "s_cd")
            ->where("s_cd.category_id = c.category_id AND  s_cd.language_id='" . (int)$language_id . "'")
            ->group_by("c.category_id");
    }
}
