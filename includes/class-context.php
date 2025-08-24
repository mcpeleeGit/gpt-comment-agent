<?php
namespace GPTCommentAgent;

class Context {
    
    /**
     * 게시글 컨텍스트 수집
     */
    public function get_post_context($post_id) {
        $post = get_post($post_id);
        if (!$post) {
            return false;
        }
        
        $context = array(
            'post_id' => $post_id,
            'post_title' => $post->post_title,
            'post_content' => $this->clean_content($post->post_content),
            'post_excerpt' => $this->get_post_excerpt($post),
            'post_date' => $post->post_date,
            'post_author' => $this->get_post_author($post->post_author),
            'categories' => $this->get_post_categories($post_id),
            'tags' => $this->get_post_tags($post_id),
            'recent_comments' => $this->get_recent_comments($post_id),
            'comment_count' => get_comments_number($post_id),
            'post_type' => $post->post_type,
            'post_status' => $post->post_status
        );
        
        return $context;
    }
    
    /**
     * 게시글 내용 정리
     */
    private function clean_content($content) {
        // HTML 태그 제거
        $content = wp_strip_all_tags($content);
        
        // 줄바꿈 정리
        $content = preg_replace('/\s+/', ' ', $content);
        
        // 특수문자 정리
        $content = str_replace(array('&nbsp;', '&amp;', '&quot;', '&lt;', '&gt;'), ' ', $content);
        
        // 길이 제한 (너무 긴 내용은 요약)
        if (strlen($content) > 2000) {
            $content = substr($content, 0, 2000) . '...';
        }
        
        return trim($content);
    }
    
    /**
     * 게시글 요약 추출
     */
    private function get_post_excerpt($post) {
        if (!empty($post->post_excerpt)) {
            return wp_strip_all_tags($post->post_excerpt);
        }
        
        // 자동 요약 생성 (첫 150자)
        $content = wp_strip_all_tags($post->post_content);
        if (strlen($content) > 150) {
            return substr($content, 0, 150) . '...';
        }
        
        return $content;
    }
    
    /**
     * 게시글 작성자 정보
     */
    private function get_post_author($author_id) {
        $author = get_userdata($author_id);
        if (!$author) {
            return 'Unknown';
        }
        
        return array(
            'id' => $author_id,
            'name' => $author->display_name,
            'role' => $this->get_user_role($author)
        );
    }
    
    /**
     * 사용자 역할 가져오기
     */
    private function get_user_role($user) {
        $roles = $user->roles;
        if (empty($roles)) {
            return 'subscriber';
        }
        
        $role_names = array(
            'administrator' => '관리자',
            'editor' => '에디터',
            'author' => '작성자',
            'contributor' => '기여자',
            'subscriber' => '구독자'
        );
        
        $role = $roles[0];
        return isset($role_names[$role]) ? $role_names[$role] : $role;
    }
    
    /**
     * 게시글 카테고리 정보
     */
    private function get_post_categories($post_id) {
        $categories = get_the_category($post_id);
        if (empty($categories)) {
            return array();
        }
        
        $category_data = array();
        foreach ($categories as $category) {
            $category_data[] = array(
                'id' => $category->term_id,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description
            );
        }
        
        return $category_data;
    }
    
    /**
     * 게시글 태그 정보
     */
    private function get_post_tags($post_id) {
        $tags = get_the_tags($post_id);
        if (empty($tags)) {
            return array();
        }
        
        $tag_data = array();
        foreach ($tags as $tag) {
            $tag_data[] = array(
                'id' => $tag->term_id,
                'name' => $tag->name,
                'slug' => $tag->slug
            );
        }
        
        return $tag_data;
    }
    
    /**
     * 최근 댓글 정보
     */
    private function get_recent_comments($post_id, $limit = 5) {
        $comments = get_comments(array(
            'post_id' => $post_id,
            'status' => 'approve',
            'number' => $limit,
            'order' => 'DESC',
            'orderby' => 'comment_date'
        ));
        
        if (empty($comments)) {
            return array();
        }
        
        $comment_data = array();
        foreach ($comments as $comment) {
            $comment_data[] = array(
                'id' => $comment->comment_ID,
                'author' => $comment->comment_author,
                'content' => $this->clean_comment_content($comment->comment_content),
                'date' => $comment->comment_date,
                'type' => $this->get_comment_type($comment)
            );
        }
        
        return $comment_data;
    }
    
    /**
     * 댓글 내용 정리
     */
    private function clean_comment_content($content) {
        $content = wp_strip_all_tags($content);
        $content = preg_replace('/\s+/', ' ', $content);
        
        // 길이 제한
        if (strlen($content) > 300) {
            $content = substr($content, 0, 300) . '...';
        }
        
        return trim($content);
    }
    
    /**
     * 댓글 타입 판별
     */
    private function get_comment_type($comment) {
        $content = strtolower($comment->comment_content);
        
        if (strpos($content, '?') !== false || 
            strpos($content, '질문') !== false || 
            strpos($content, '궁금') !== false) {
            return 'question';
        }
        
        if (strpos($content, '감사') !== false || 
            strpos($content, '좋') !== false || 
            strpos($content, '훌륭') !== false) {
            return 'positive';
        }
        
        if (strpos($content, '문제') !== false || 
            strpos($content, '오류') !== false || 
            strpos($content, '개선') !== false) {
            return 'feedback';
        }
        
        return 'general';
    }
    
    /**
     * 컨텍스트를 GPT 프롬프트용 텍스트로 변환
     */
    public function format_for_gpt($context) {
        $prompt = "게시글 정보:\n";
        $prompt .= "제목: {$context['post_title']}\n";
        $prompt .= "내용: {$context['post_content']}\n";
        
        if (!empty($context['post_excerpt'])) {
            $prompt .= "요약: {$context['post_excerpt']}\n";
        }
        
        if (!empty($context['categories'])) {
            $categories = array_map(function($cat) { return $cat['name']; }, $context['categories']);
            $prompt .= "카테고리: " . implode(', ', $categories) . "\n";
        }
        
        if (!empty($context['tags'])) {
            $tags = array_map(function($tag) { return $tag['name']; }, $context['tags']);
            $prompt .= "태그: " . implode(', ', $tags) . "\n";
        }
        
        if (!empty($context['recent_comments'])) {
            $prompt .= "\n최근 댓글:\n";
            foreach ($context['recent_comments'] as $comment) {
                $prompt .= "- {$comment['author']}: {$comment['content']}\n";
            }
        }
        
        return $prompt;
    }
}
