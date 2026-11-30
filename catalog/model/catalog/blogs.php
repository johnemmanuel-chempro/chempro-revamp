<?php
namespace Opencart\Catalog\Model\Catalog;

class Blogs extends \Opencart\System\Engine\Model {
    public function getAllArticles($start = 0, $limit = 6, $tags = null) {
        $this->load->model('cms/article');
        $filter_data = [
            'sort' => 'date_added',
            'order' => 'DESC',
            'start' => $start,
            'limit' => $limit
        ];
        if ($tags && is_array($tags) && !in_array('All', $tags)) {
            $filter_data['tags'] = $tags;
        } elseif ($tags && !is_array($tags) && $tags !== 'All') {
            $filter_data['tag'] = $tags;
        }
        $articles = $this->model_cms_article->getArticles($filter_data);
        foreach ($articles as &$article) {
            // Fix image path
            if (!empty($article['image'])) {
                $article['image'] = 'image/' . ltrim($article['image'], '/');
            }
            // Listing text: excerpt, else truncated body
            $raw = '';
            if (!empty($article['excerpt'])) {
                $raw = strip_tags(html_entity_decode($article['excerpt'], ENT_QUOTES, 'UTF-8'));
            }
            if ($raw === '' && !empty($article['description'])) {
                $raw = strip_tags(html_entity_decode($article['description'], ENT_QUOTES, 'UTF-8'));
            }
            if ($raw !== '') {
                $article['description'] = mb_strlen($raw) > 150 ? mb_substr($raw, 0, 150) . '...' : $raw;
            }
                // Ensure date_added is in a format Twig can parse
                if (!empty($article['date_added'])) {
                    $timestamp = strtotime($article['date_added']);
                    if ($timestamp !== false) {
                        $article['date_added'] = date('Y-m-d H:i:s', $timestamp);
                    }
                }
        }
        unset($article);
        return $articles;
    }

    public function getTotalArticles($tags = null) {
        $this->load->model('cms/article');
        if ($tags && is_array($tags) && count($tags) > 0) {
            return $this->model_cms_article->getTotalArticles(['tags' => $tags]);
        }
        return $this->model_cms_article->getTotalArticles();
    }

    public function getAllTags() {
        $this->load->model('cms/article');
        $tags = $this->model_cms_article->getAllTags();
        // Ensure unique and non-empty tags
        $tags = array_filter(array_unique($tags));

        // Count articles per tag
        $tagCounts = [];
        $totalTagBlogCount = 0; // Sum of all tag blog counts
        foreach ($tags as $tag) {
            if ($tag) {
                // Get articles with this specific tag and count them strictly
                $articles = $this->model_cms_article->getArticles(['tag' => $tag, 'strict_tag' => true]);
                $tagCounts[$tag] = 0;
                foreach ($articles as $article) {
                    // If article has multiple tags, ensure exact match
                    if (isset($article['tags'])) {
                        $articleTags = is_array($article['tags']) ? $article['tags'] : explode(',', $article['tags']);
                        $articleTags = array_map('trim', $articleTags);
                        if (in_array($tag, $articleTags, true)) {
                            $tagCounts[$tag]++;
                        }
                    } elseif (isset($article['tag'])) {
                        if ($article['tag'] === $tag) {
                            $tagCounts[$tag]++;
                        }
                    }
                }
                $totalTagBlogCount += $tagCounts[$tag];
            }
        }
        // $totalTagBlogCount now contains the sum of all tag blog counts

        // 'All' tag: count of all blogs regardless of tag
        $allTagCount = $this->model_cms_article->getTotalArticles();
        $result = [];
        $result[] = ['name' => 'All', 'count' => $allTagCount];
        foreach ($tagCounts as $tag => $count) {
            $result[] = ['name' => $tag, 'count' => $count];
        }
        return $result;
    }
}
