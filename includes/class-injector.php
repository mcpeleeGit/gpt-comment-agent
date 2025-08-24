<?php
namespace GPTCommentAgent;

class Injector {
    
    public function __construct() {
        add_action('wp_footer', array($this, 'inject_comment_script'));
        add_action('wp_ajax_gpt_insert_comment', array($this, 'ajax_insert_comment'));
        add_action('wp_ajax_nopriv_gpt_insert_comment', array($this, 'ajax_insert_comment'));
    }
    
    /**
     * 댓글 주입 스크립트 추가
     */
    public function inject_comment_script() {
        // 플러그인이 비활성화되어 있으면 실행하지 않음
        if (!get_option('gpt_comment_agent_enabled', '0')) {
            return;
        }
        
        // API Key가 없으면 실행하지 않음
        if (empty(get_option('gpt_comment_agent_openai_api_key', ''))) {
            return;
        }
        
        // 단일 포스트나 페이지에서만 실행
        if (!is_singular()) {
            return;
        }
        
        // 로그인한 사용자만 실행
        if (!current_user_can('edit_posts')) {
            return;
        }
        
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // 댓글창 찾기 함수
            function findCommentTextarea() {
                // 일반적인 댓글창 선택자들
                var selectors = [
                    '#comment',
                    '#commentform textarea[name="comment"]',
                    '.comment-form textarea[name="comment"]',
                    'textarea[name="comment"]',
                    '.comment-respond textarea',
                    '#respond textarea'
                ];
                
                for (var i = 0; i < selectors.length; i++) {
                    var textarea = $(selectors[i]);
                    if (textarea.length > 0) {
                        return textarea;
                    }
                }
                
                // 테마별 커스텀 선택자
                var customSelectors = [
                    '.comment-form-comment textarea',
                    '.comment-form textarea',
                    '.comment-respond .comment-form textarea',
                    '#commentform .comment-form-comment textarea'
                ];
                
                for (var i = 0; i < customSelectors.length; i++) {
                    var textarea = $(customSelectors[i]);
                    if (textarea.length > 0) {
                        return textarea;
                    }
                }
                
                return null;
            }
            
            // 댓글 주입 함수
            window.gptInsertComment = function(commentText) {
                var textarea = findCommentTextarea();
                
                if (!textarea) {
                    console.error('댓글창을 찾을 수 없습니다.');
                    alert('댓글창을 찾을 수 없습니다. 페이지를 새로고침해주세요.');
                    return false;
                }
                
                // 기존 내용이 있으면 백업
                var existingContent = textarea.val();
                if (existingContent && existingContent.trim() !== '') {
                    if (!confirm('댓글창에 이미 내용이 있습니다. 덮어쓰시겠습니까?')) {
                        return false;
                    }
                }
                
                // 댓글 주입
                textarea.val(commentText);
                
                // 포커스 이동
                textarea.focus();
                
                // 스크롤 이동
                $('html, body').animate({
                    scrollTop: textarea.offset().top - 100
                }, 500);
                
                // 성공 메시지
                if (typeof gptCommentAgent !== 'undefined' && gptCommentAgent.strings) {
                    alert(gptCommentAgent.strings.success || '댓글이 댓글창에 주입되었습니다.');
                } else {
                    alert('댓글이 댓글창에 주입되었습니다.');
                }
                
                // 팝업 닫기
                $('#gpt-comment-agent-popup').hide();
                
                return true;
            };
            
            // 댓글창 자동 감지 및 강조
            function highlightCommentArea() {
                var textarea = findCommentTextarea();
                if (textarea) {
                    textarea.addClass('gpt-highlighted');
                    setTimeout(function() {
                        textarea.removeClass('gpt-highlighted');
                    }, 2000);
                }
            }
            
            // 페이지 로드 시 댓글창 감지
            highlightCommentArea();
            
            // 댓글창 변경 감지 (AJAX 로딩 등)
            $(document).on('DOMNodeInserted', function(e) {
                if ($(e.target).find('textarea[name="comment"]').length > 0) {
                    highlightCommentArea();
                }
            });
        });
        </script>
        
        <style>
        .gpt-highlighted {
            border: 2px solid #0073aa !important;
            box-shadow: 0 0 10px rgba(0, 115, 170, 0.3) !important;
            transition: all 0.3s ease;
        }
        </style>
        <?php
    }
    
    /**
     * AJAX 댓글 주입 처리
     */
    public function ajax_insert_comment() {
        // 보안 검증
        if (!wp_verify_nonce($_POST['nonce'], 'gpt_comment_agent_nonce')) {
            wp_die('보안 검증 실패');
        }
        
        // 권한 확인
        if (!current_user_can('edit_posts')) {
            wp_die('권한이 없습니다');
        }
        
        $comment_text = sanitize_textarea_field($_POST['comment']);
        $post_id = intval($_POST['post_id']);
        
        if (empty($comment_text)) {
            wp_send_json_error('댓글 내용이 비어있습니다.');
        }
        
        // 게시글 존재 확인
        $post = get_post($post_id);
        if (!$post) {
            wp_send_json_error('게시글을 찾을 수 없습니다.');
        }
        
        // 댓글 데이터 준비
        $comment_data = array(
            'comment_post_ID' => $post_id,
            'comment_content' => $comment_text,
            'comment_author' => wp_get_current_user()->display_name,
            'comment_author_email' => wp_get_current_user()->user_email,
            'comment_author_url' => wp_get_current_user()->user_url,
            'comment_type' => 'comment',
            'comment_parent' => 0,
            'user_id' => get_current_user_id(),
            'comment_date' => current_time('mysql'),
            'comment_date_gmt' => current_time('mysql', 1)
        );
        
        // 댓글 삽입
        $comment_id = wp_insert_comment($comment_data);
        
        if ($comment_id) {
            // 성공 응답
            wp_send_json_success(array(
                'comment_id' => $comment_id,
                'message' => '댓글이 성공적으로 등록되었습니다.'
            ));
        } else {
            // 실패 응답
            wp_send_json_error('댓글 등록에 실패했습니다.');
        }
    }
    
    /**
     * 댓글창 위치 감지 및 안내
     */
    public function detect_comment_area() {
        // 다양한 테마의 댓글창 위치를 감지
        $comment_selectors = array(
            'default' => array(
                'textarea' => '#comment',
                'form' => '#commentform',
                'respond' => '#respond'
            ),
            'genesis' => array(
                'textarea' => '.comment-form-comment textarea',
                'form' => '.comment-form',
                'respond' => '.comment-respond'
            ),
            'divi' => array(
                'textarea' => '.et_pb_comments_module textarea',
                'form' => '.et_pb_comments_module form',
                'respond' => '.et_pb_comments_module'
            ),
            'astra' => array(
                'textarea' => '.comment-form-comment textarea',
                'form' => '.comment-form',
                'respond' => '.comment-respond'
            )
        );
        
        return $comment_selectors;
    }
    
    /**
     * 댓글창 강조 표시
     */
    public function highlight_comment_area() {
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // 댓글창 찾기
            var commentArea = $('#comment, .comment-form textarea, textarea[name="comment"]');
            
            if (commentArea.length > 0) {
                // 강조 효과
                commentArea.addClass('gpt-comment-highlight');
                
                // 스크롤 이동
                $('html, body').animate({
                    scrollTop: commentArea.offset().top - 100
                }, 800);
                
                // 강조 효과 제거
                setTimeout(function() {
                    commentArea.removeClass('gpt-comment-highlight');
                }, 3000);
            }
        });
        </script>
        
        <style>
        .gpt-comment-highlight {
            border: 3px solid #0073aa !important;
            box-shadow: 0 0 15px rgba(0, 115, 170, 0.5) !important;
            transform: scale(1.02);
            transition: all 0.3s ease;
        }
        
        .gpt-comment-highlight:focus {
            border-color: #005a87 !important;
            box-shadow: 0 0 20px rgba(0, 115, 170, 0.7) !important;
        }
        </style>
        <?php
    }
}
