<?php
/**
 * GPT Comment Agent Popup Template
 * 
 * 이 파일은 팝업의 HTML 구조를 정의합니다.
 * 실제로는 Assets 클래스에서 직접 렌더링하므로 참고용입니다.
 */

// 직접 접근 방지
if (!defined('ABSPATH')) {
    exit;
}
?>

<!-- 
GPT Comment Agent Popup Template

실제 구현에서는 Assets 클래스의 render_popup_template() 메서드에서
이 HTML을 직접 출력하므로, 이 파일은 참고용입니다.

주요 구성 요소:
1. 플로팅 버튼 (우하단 고정)
2. 팝업 오버레이
3. 팝업 컨테이너
   - 헤더 (제목 + 닫기 버튼)
   - 컨텐츠 영역
     - 좌측: 컨텍스트 패널 (게시글 정보 + 최근 댓글)
     - 우측: 채팅 패널 (프롬프트 + 입력 + 응답)

사용법:
1. 게시글 편집 화면에서 우하단 "GPT Agent" 버튼 클릭
2. 팝업에서 게시글 정보와 최근 댓글 확인
3. 프롬프트 템플릿 선택 또는 직접 입력
4. "생성하기" 버튼으로 댓글 생성
5. "댓글창에 넣기" 버튼으로 댓글창에 자동 주입
-->

<div id="gpt-comment-agent-popup" class="gpt-comment-agent-popup" style="display: none;">
    <!-- 오버레이 -->
    <div class="gpt-popup-overlay"></div>
    
    <!-- 팝업 컨테이너 -->
    <div class="gpt-popup-container">
        <!-- 헤더 -->
        <div class="gpt-popup-header">
            <h3>GPT Comment Agent</h3>
            <button type="button" class="gpt-popup-close" id="gpt-popup-close">&times;</button>
        </div>
        
        <!-- 컨텐츠 -->
        <div class="gpt-popup-content">
            <!-- 좌측: 컨텍스트 패널 -->
            <div class="gpt-context-panel">
                <!-- 게시글 정보 -->
                <h4>게시글 정보</h4>
                <div class="gpt-post-info">
                    <div class="gpt-post-title">
                        <strong>제목:</strong> <span id="gpt-post-title"></span>
                    </div>
                    <div class="gpt-post-category">
                        <strong>카테고리:</strong> <span id="gpt-post-category"></span>
                    </div>
                    <div class="gpt-post-tags">
                        <strong>태그:</strong> <span id="gpt-post-tags"></span>
                    </div>
                    <div class="gpt-post-excerpt">
                        <strong>요약:</strong> <span id="gpt-post-excerpt"></span>
                    </div>
                </div>
                
                <!-- 최근 댓글 -->
                <h4>최근 댓글</h4>
                <div class="gpt-recent-comments" id="gpt-recent-comments">
                    <div class="gpt-loading">로딩 중...</div>
                </div>
            </div>
            
            <!-- 우측: 채팅 패널 -->
            <div class="gpt-chat-panel">
                <!-- 프롬프트 템플릿 -->
                <div class="gpt-prompt-templates">
                    <h4>프롬프트 템플릿</h4>
                    <div class="gpt-template-buttons">
                        <button type="button" class="gpt-template-btn" data-template="summary">
                            독자가 이해하기 쉽게 3문장 요약 코멘트
                        </button>
                        <button type="button" class="gpt-template-btn" data-template="professional">
                            정중한 톤의 운영자 답글
                        </button>
                        <button type="button" class="gpt-template-btn" data-template="friendly">
                            친근한 톤의 댓글
                        </button>
                        <button type="button" class="gpt-template-btn" data-template="question">
                            질문에 대한 답변
                        </button>
                    </div>
                </div>
                
                <!-- 채팅 입력 -->
                <div class="gpt-chat-input">
                    <textarea 
                        id="gpt-user-input" 
                        placeholder="원하는 댓글 스타일이나 내용을 입력하세요... (Ctrl+Enter로 빠른 생성)"
                        rows="4"
                    ></textarea>
                    <button type="button" id="gpt-generate-btn" class="gpt-generate-btn">
                        생성하기
                    </button>
                </div>
                
                <!-- 채팅 응답 -->
                <div class="gpt-chat-response">
                    <div id="gpt-response-content" class="gpt-response-content" style="display: none;">
                        <h4>생성된 댓글 (편집 가능)</h4>
                        <textarea 
                            id="gpt-response-text" 
                            class="gpt-response-textarea"
                            placeholder="생성된 댓글이 여기에 표시됩니다. 필요에 따라 편집하세요..."
                            rows="6"
                        ></textarea>
                        <div class="gpt-response-actions">
                            <button type="button" id="gpt-insert-btn" class="gpt-insert-btn">
                                댓글창에 넣기
                            </button>
                            <small class="gpt-edit-note">💡 위 텍스트를 편집한 후 '댓글창에 넣기' 버튼을 클릭하세요</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 플로팅 버튼 -->
<div id="gpt-comment-agent-floating" class="gpt-comment-agent-floating">
    <button type="button" class="gpt-agent-btn" id="gpt-agent-trigger">
        <span class="gpt-agent-icon">🤖</span>
        <span class="gpt-agent-text">GPT Agent</span>
    </button>
</div>

<!-- 
JavaScript 초기화 예시:

jQuery(document).ready(function($) {
    // 플로팅 버튼 클릭 이벤트
    $('#gpt-agent-trigger').on('click', function() {
        $('#gpt-comment-agent-popup').show();
        loadPostContext();
        loadRecentComments();
    });
    
    // 팝업 닫기 이벤트
    $('#gpt-popup-close, .gpt-popup-overlay').on('click', function() {
        $('#gpt-comment-agent-popup').hide();
    });
    
    // ESC 키로 팝업 닫기
    $(document).on('keydown', function(e) {
        if (e.key === 'Escape') {
            $('#gpt-comment-agent-popup').hide();
        }
    });
    
    // 프롬프트 템플릿 버튼 이벤트
    $('.gpt-template-btn').on('click', function() {
        const template = $(this).data('template');
        applyPromptTemplate(template);
    });
    
    // 댓글 생성 버튼 이벤트
    $('#gpt-generate-btn').on('click', function() {
        generateComment();
    });
    
    // 댓글 주입 버튼 이벤트
    $('#gpt-insert-btn').on('click', function() {
        insertCommentToTextarea();
    });
});

// 컨텍스트 로드 함수
function loadPostContext() {
    // 게시글 정보를 페이지에서 추출하여 설정
    const postTitle = $('h1.entry-title, h1.post-title').text() || '제목 없음';
    const categories = [];
    const tags = [];
    
    // 카테고리 추출
    $('.entry-categories a, .post-categories a, .category a').each(function() {
        categories.push($(this).text().trim());
    });
    
    // 태그 추출
    $('.entry-tags a, .post-tags a, .tags a').each(function() {
        tags.push($(this).text().trim());
    });
    
    // DOM에 설정
    $('#gpt-post-title').text(postTitle);
    $('#gpt-post-category').text(categories.length > 0 ? categories.join(', ') : '카테고리 없음');
    $('#gpt-post-tags').text(tags.length > 0 ? tags.join(', ') : '태그 없음');
}

// 최근 댓글 로드 함수
function loadRecentComments() {
    // REST API를 통해 최근 댓글을 가져와서 표시
    // 실제 구현에서는 WordPress REST API 엔드포인트를 호출
}

// 프롬프트 템플릿 적용 함수
function applyPromptTemplate(template) {
    const templates = {
        summary: '독자가 이해하기 쉽게 3문장 요약 코멘트를 작성해주세요.',
        professional: '정중한 톤의 운영자 답글을 작성해주세요.',
        friendly: '친근한 톤의 댓글을 작성해주세요.',
        question: '질문에 대한 답변을 작성해주세요.'
    };
    
    if (templates[template]) {
        $('#gpt-user-input').val(templates[template]);
        
        // 템플릿 버튼 활성화 상태 변경
        $('.gpt-template-btn').removeClass('active');
        $('[data-template="' + template + '"]').addClass('active');
    }
}

// 댓글 생성 함수
function generateComment() {
    const prompt = $('#gpt-user-input').val().trim();
    if (!prompt) {
        alert('프롬프트를 입력해주세요.');
        return;
    }
    
    // OpenAI API 호출하여 댓글 생성
    // 실제 구현에서는 WordPress REST API를 통해 서버에서 처리
}

// 댓글 주입 함수
function insertCommentToTextarea() {
    const commentText = $('#gpt-response-text').text();
    if (!commentText) {
        alert('주입할 댓글이 없습니다.');
        return;
    }
    
    // 댓글창 찾기
    const textarea = $('#comment, textarea[name="comment"]');
    if (textarea.length > 0) {
        textarea.val(commentText);
        textarea.focus();
        
        // 팝업 닫기
        $('#gpt-comment-agent-popup').hide();
        
        alert('댓글이 댓글창에 주입되었습니다.');
    } else {
        alert('댓글창을 찾을 수 없습니다.');
    }
}
-->
