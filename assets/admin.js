/**
 * GPT Comment Agent JavaScript
 */

(function($) {
    'use strict';
    
    // 전역 변수
    let currentPostContext = null;
    let isGenerating = false;
    
    // DOM 로드 완료 후 초기화
    $(document).ready(function() {
        initializeGPTAgent();
    });
    
    /**
     * GPT Agent 초기화
     */
    function initializeGPTAgent() {
        // 플로팅 버튼 이벤트
        $(document).on('click', '#gpt-agent-trigger', function(e) {
            e.preventDefault();
            openGPTAgent();
        });
        
        // 팝업 닫기 이벤트
        $(document).on('click', '#gpt-popup-close, .gpt-popup-overlay', function(e) {
            e.preventDefault();
            closeGPTAgent();
        });
        
        // ESC 키로 팝업 닫기
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape') {
                closeGPTAgent();
            }
        });
        
        // 프롬프트 템플릿 버튼 이벤트
        $(document).on('click', '.gpt-template-btn', function(e) {
            e.preventDefault();
            const template = $(this).data('template');
            applyPromptTemplate(template);
        });
        
        // 댓글 생성 버튼 이벤트
        $(document).on('click', '#gpt-generate-btn', function(e) {
            e.preventDefault();
            generateComment();
        });
        
        // 댓글 주입 버튼 이벤트
        $(document).on('click', '#gpt-insert-btn', function(e) {
            e.preventDefault();
            insertCommentToTextarea();
        });
        
        // 사용자 입력 필드 이벤트
        $('#gpt-user-input').on('keydown', function(e) {
            if (e.ctrlKey && e.key === 'Enter') {
                e.preventDefault();
                generateComment();
            }
        });
    }
    
    /**
     * GPT Agent 팝업 열기
     */
    function openGPTAgent() {
        // 팝업 표시
        $('#gpt-comment-agent-popup').show();
        
        // 컨텍스트 정보 로드
        loadPostContext();
        
        // 최근 댓글 로드
        loadRecentComments();
        
        // 입력 필드 초기화
        $('#gpt-user-input').val('').focus();
        
        // 응답 영역 숨기기
        $('#gpt-response-content').hide();
        
        // 템플릿 버튼 활성화 상태 초기화
        $('.gpt-template-btn').removeClass('active');
    }
    
    /**
     * GPT Agent 팝업 닫기
     */
    function closeGPTAgent() {
        $('#gpt-comment-agent-popup').hide();
        
        // 생성 중이면 중단
        if (isGenerating) {
            isGenerating = false;
        }
        
        // 입력 필드 초기화
        $('#gpt-user-input').val('');
        
        // 응답 영역 숨기기
        $('#gpt-response-content').hide();
    }
    
    /**
     * 게시글 컨텍스트 로드
     */
    function loadPostContext() {
        if (!gptCommentAgent || !gptCommentAgent.postId) {
            console.error('게시글 ID를 찾을 수 없습니다.');
            return;
        }
        
        // 게시글 기본 정보 설정
        $('#gpt-post-title').text(gptCommentAgent.postTitle || '제목 없음');
        
        // 카테고리 정보 설정
        const categories = getPostCategories();
        $('#gpt-post-category').text(categories.length > 0 ? categories.join(', ') : '카테고리 없음');
        
        // 태그 정보 설정
        const tags = getPostTags();
        $('#gpt-post-tags').text(tags.length > 0 ? tags.join(', ') : '태그 없음');
        
        // 요약 정보 설정
        const excerpt = getPostExcerpt();
        $('#gpt-post-excerpt').text(excerpt || '요약 정보 없음');
        
        // 컨텍스트 객체 생성
        currentPostContext = {
            post_id: gptCommentAgent.postId,
            post_title: gptCommentAgent.postTitle,
            categories: categories,
            tags: tags,
            excerpt: excerpt
        };
    }
    
    /**
     * 게시글 카테고리 가져오기
     */
    function getPostCategories() {
        // WordPress에서 카테고리 정보를 가져오는 방법
        // 실제 구현에서는 페이지에 있는 카테고리 정보를 파싱하거나
        // REST API를 통해 가져올 수 있습니다.
        const categoryElements = $('.entry-categories a, .post-categories a, .category a');
        const categories = [];
        
        categoryElements.each(function() {
            categories.push($(this).text().trim());
        });
        
        return categories;
    }
    
    /**
     * 게시글 태그 가져오기
     */
    function getPostTags() {
        const tagElements = $('.entry-tags a, .post-tags a, .tags a');
        const tags = [];
        
        tagElements.each(function() {
            tags.push($(this).text().trim());
        });
        
        return tags;
    }
    
    /**
     * 게시글 요약 가져오기
     */
    function getPostExcerpt() {
        const excerptElement = $('.entry-summary, .post-excerpt, .excerpt');
        if (excerptElement.length > 0) {
            return excerptElement.text().trim();
        }
        
        // 요약이 없으면 본문의 첫 부분을 사용
        const contentElement = $('.entry-content, .post-content, .content');
        if (contentElement.length > 0) {
            const content = contentElement.text().trim();
            return content.length > 150 ? content.substring(0, 150) + '...' : content;
        }
        
        return '';
    }
    
    /**
     * 최근 댓글 로드
     */
    function loadRecentComments() {
        if (!gptCommentAgent || !gptCommentAgent.postId) {
            return;
        }
        
        // WordPress AJAX를 통해 최근 댓글 가져오기
        $.ajax({
            url: gptCommentAgent.ajaxUrl,
            method: 'POST',
            data: {
                action: 'gpt_get_post_context',
                nonce: gptCommentAgent.ajaxNonce,
                post_id: gptCommentAgent.postId
            },
            success: function(response) {
                if (response.success && response.data && response.data.recent_comments && response.data.recent_comments.length > 0) {
                    displayRecentComments(response.data.recent_comments);
                } else {
                    $('#gpt-recent-comments').html('<div class="gpt-no-comments">아직 댓글이 없습니다.</div>');
                }
            },
            error: function(xhr, status, error) {
                console.error('최근 댓글 로드 실패:', error);
                $('#gpt-recent-comments').html('<div class="gpt-error">댓글을 불러올 수 없습니다.</div>');
            }
        });
    }
    
    /**
     * 최근 댓글 표시
     */
    function displayRecentComments(comments) {
        let html = '';
        
        comments.forEach(function(comment) {
            html += '<div class="gpt-comment-item">';
            html += '<div class="gpt-comment-author"><strong>' + comment.author + '</strong></div>';
            html += '<div class="gpt-comment-content">' + comment.content + '</div>';
            html += '<div class="gpt-comment-date">' + formatDate(comment.date) + '</div>';
            html += '</div>';
        });
        
        $('#gpt-recent-comments').html(html);
    }
    
    /**
     * 날짜 포맷팅
     */
    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('ko-KR', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }
    
    /**
     * 프롬프트 템플릿 적용
     */
    function applyPromptTemplate(template) {
        let prompt = '';
        
        switch (template) {
            case 'summary':
                prompt = '독자가 이해하기 쉽게 3문장 요약 코멘트를 작성해주세요.';
                break;
            case 'professional':
                prompt = '정중한 톤의 운영자 답글을 작성해주세요.';
                break;
            case 'friendly':
                prompt = '친근한 톤의 댓글을 작성해주세요.';
                break;
            case 'question':
                prompt = '질문에 대한 답변을 작성해주세요.';
                break;
            default:
                prompt = '';
        }
        
        if (prompt) {
            $('#gpt-user-input').val(prompt);
            
            // 템플릿 버튼 활성화 상태 변경
            $('.gpt-template-btn').removeClass('active');
            $('[data-template="' + template + '"]').addClass('active');
        }
    }
    
    /**
     * 댓글 생성
     */
    function generateComment() {
        if (isGenerating) {
            return;
        }
        
        const prompt = $('#gpt-user-input').val().trim();
        if (!prompt) {
            showError('프롬프트를 입력해주세요.');
            return;
        }
        
        if (!currentPostContext) {
            showError('게시글 정보를 불러올 수 없습니다.');
            return;
        }
        
        // 생성 상태 설정
        isGenerating = true;
        $('#gpt-generate-btn').prop('disabled', true).text('생성 중...');
        
        // 응답 영역 초기화
        $('#gpt-response-content').hide();
        
        // Request 데이터 준비
        const requestData = {
            post_id: currentPostContext.post_id,
            prompt: prompt,
            tone: getCurrentTone()
        };
        
        // Request 정보 표시
        displayRequestInfo(requestData);
        
        // WordPress AJAX를 통해 댓글 생성
        $.ajax({
            url: gptCommentAgent.ajaxUrl,
            method: 'POST',
            data: {
                action: 'gpt_generate_comment',
                nonce: gptCommentAgent.ajaxNonce,
                post_id: requestData.post_id,
                prompt: requestData.prompt,
                tone: requestData.tone
            },
            success: function(response) {
                // Response 정보 표시
                displayResponseInfo(response);
                
                console.log('=== GPT Comment Agent 응답 처리 시작 ===');
                console.log('전체 응답:', response);
                console.log('response.success:', response.success);
                console.log('response.data:', response.data);
                
                if (response.success && response.data) {
                    // 새로운 GPT-5 API 응답 구조 처리
                    let comment = '';
                    
                    if (response.data.comment) {
                        // 직접 comment 필드가 있는 경우
                        comment = response.data.comment;
                        console.log('comment 필드에서 추출:', comment);
                    } else if (response.data && typeof response.data === 'string') {
                        // data 자체가 문자열인 경우
                        comment = response.data;
                        console.log('data 자체가 문자열:', comment);
                    } else {
                        // 복잡한 응답 구조인 경우 파싱 시도
                        console.log('복잡한 응답 구조:', response.data);
                        
                        // GPT-5 API 응답에서 text 추출 시도 (실제 응답 구조에 맞춤)
                        if (response.data.output && Array.isArray(response.data.output)) {
                            // output[1]['content'][0]['text'] 경로 (실제 응답 구조)
                            if (response.data.output[1] && response.data.output[1].content && response.data.output[1].content[0] && response.data.output[1].content[0].text) {
                                comment = response.data.output[1].content[0].text;
                                console.log('GPT-5 API에서 output[1]로 text 추출 성공:', comment);
                            } else if (response.data.output[0] && response.data.output[0].content && response.data.output[0].content[0] && response.data.output[0].content[0].text) {
                                comment = response.data.output[0].content[0].text;
                                console.log('GPT-5 API에서 output[0]으로 text 추출 성공:', comment);
                            } else {
                                // output 배열 순회
                                for (let item of response.data.output) {
                                    if (item.type === 'message' && item.status === 'completed' && item.content) {
                                        for (let contentItem of item.content) {
                                            if (contentItem.type === 'output_text' && contentItem.text) {
                                                comment = contentItem.text;
                                                console.log('GPT-5 API에서 output 순회로 text 추출 성공:', comment);
                                                break;
                                            }
                                        }
                                        if (comment) break;
                                    }
                                }
                            }
                        } else if (Array.isArray(response.data)) {
                            // 기존 방식 (하위 호환성)
                            if (response.data[1] && response.data[1].content && response.data[1].content[0] && response.data[1].content[0].text) {
                                comment = response.data[1].content[0].text;
                                console.log('GPT-5 API에서 data[1]로 text 추출 성공:', comment);
                            } else if (response.data[0] && response.data[0].content && response.data[0].content[0] && response.data[0].content[0].text) {
                                comment = response.data[0].content[0].text;
                                console.log('GPT-5 API에서 data[0]으로 text 추출 성공:', comment);
                            } else {
                                // 일반적인 순회 방식
                                for (let item of response.data) {
                                    if (item.type === 'message' && item.status === 'completed' && item.content) {
                                        for (let contentItem of item.content) {
                                            if (contentItem.type === 'output_text' && contentItem.text) {
                                                comment = contentItem.text;
                                                console.log('GPT-5 API에서 순회로 text 추출 성공:', comment);
                                                break;
                                            }
                                        }
                                        if (comment) break;
                                    }
                                }
                            }
                        }
                        
                        if (!comment) {
                            comment = '응답을 파싱할 수 없습니다. 원본 응답: ' + JSON.stringify(response.data);
                        }
                    }
                    
                    if (comment && comment !== '응답을 파싱할 수 없습니다.') {
                        displayGeneratedComment(comment);
                        showSuccess('댓글이 성공적으로 생성되었습니다.');
                    } else {
                        showError('댓글 내용을 추출할 수 없습니다.');
                    }
                } else {
                    let errorMessage = '댓글 생성에 실패했습니다.';
                    if (response.data) {
                        errorMessage = response.data;
                    }
                    showError(errorMessage);
                }
            },
            error: function(xhr, status, error) {
                console.error('댓글 생성 실패:', error);
                
                // Error Response 정보 표시
                displayErrorInfo(xhr, status, error);
                
                let errorMessage = '댓글 생성 중 오류가 발생했습니다.';
                if (xhr.responseJSON && xhr.responseJSON.data) {
                    errorMessage = xhr.responseJSON.data;
                }
                
                showError(errorMessage);
            },
            complete: function() {
                // 생성 상태 해제
                isGenerating = false;
                $('#gpt-generate-btn').prop('disabled', false).text('생성하기');
            }
        });
    }
    
    /**
     * 현재 선택된 톤 가져오기
     */
    function getCurrentTone() {
        // 설정에서 기본 톤을 가져오거나, 사용자가 선택한 톤을 반환
        return 'professional'; // 기본값
    }
    
    /**
     * Request 정보 표시
     */
    function displayRequestInfo(requestData) {
        let requestHtml = '<div class="gpt-debug-section">';
        requestHtml += '<h5>📤 Request 정보</h5>';
        requestHtml += '<div class="gpt-debug-content">';
        requestHtml += '<div><strong>URL:</strong> ' + gptCommentAgent.ajaxUrl + '</div>';
        requestHtml += '<div><strong>Method:</strong> POST</div>';
        requestHtml += '<div><strong>Action:</strong> gpt_generate_comment</div>';
        requestHtml += '<div><strong>Data:</strong></div>';
        requestHtml += '<pre>' + JSON.stringify({
            action: 'gpt_generate_comment',
            nonce: gptCommentAgent.ajaxNonce,
            post_id: requestData.post_id,
            prompt: requestData.prompt,
            tone: requestData.tone
        }, null, 2) + '</pre>';
        requestHtml += '</div></div>';
        
        // 기존 디버그 정보 제거
        $('.gpt-debug-section').remove();
        
        // Request 정보를 응답 영역 위에 추가
        $('#gpt-chat-response').prepend(requestHtml);
    }
    
    /**
     * Response 정보 표시
     */
    function displayResponseInfo(response) {
        let responseHtml = '<div class="gpt-debug-section">';
        responseHtml += '<h5>📥 Response 정보</h5>';
        responseHtml += '<div class="gpt-debug-content">';
        responseHtml += '<div><strong>Status:</strong> Success</div>';
        
        // 실제 댓글 내용만 별도로 표시
        if (response.data) {
            let commentText = '';
            
            if (typeof response.data === 'string') {
                commentText = response.data;
            } else if (response.data.comment) {
                commentText = response.data.comment;
            } else if (response.data.output && Array.isArray(response.data.output)) {
                // output[1]['content'][0]['text'] 경로 (실제 응답 구조)
                if (response.data.output[1] && response.data.output[1].content && response.data.output[1].content[0] && response.data.output[1].content[0].text) {
                    commentText = response.data.output[1].content[0].text;
                } else if (response.data.output[0] && response.data.output[0].content && response.data.output[0].content[0] && response.data.output[0].content[0].text) {
                    commentText = response.data.output[0].content[0].text;
                } else {
                    // output 배열 순회
                    for (let item of response.data.output) {
                        if (item.type === 'message' && item.status === 'completed' && item.content) {
                            for (let contentItem of item.content) {
                                if (contentItem.type === 'output_text' && contentItem.text) {
                                    commentText = contentItem.text;
                                    break;
                                }
                            }
                            if (commentText) break;
                        }
                    }
                }
            } else if (Array.isArray(response.data)) {
                // 기존 방식 (하위 호환성)
                if (response.data[1] && response.data[1].content && response.data[1].content[0] && response.data[1].content[0].text) {
                    commentText = response.data[1].content[0].text;
                } else if (response.data[0] && response.data[0].content && response.data[0].content[0] && response.data[0].content[0].text) {
                    commentText = response.data[0].content[0].text;
                } else {
                    // 일반적인 순회 방식
                    for (let item of response.data) {
                        if (item.type === 'message' && item.status === 'completed' && item.content) {
                            for (let contentItem of item.content) {
                                if (contentItem.type === 'output_text' && contentItem.text) {
                                    commentText = contentItem.text;
                                    break;
                                }
                            }
                            if (commentText) break;
                        }
                    }
                }
            }
            
            if (commentText) {
                const decodedComment = decodeUnicode(commentText);
                responseHtml += '<div><strong>실제 댓글 내용:</strong></div>';
                responseHtml += '<div style="background: #f8f9fa; padding: 10px; border-radius: 4px; margin: 10px 0; white-space: pre-wrap;">' + decodedComment + '</div>';
            }
        }
        
        responseHtml += '<div><strong>전체 Response Data:</strong></div>';
        responseHtml += '<pre>' + JSON.stringify(response, null, 2) + '</pre>';
        responseHtml += '</div></div>';
        
        // Response 정보를 Request 정보 아래에 추가
        $('.gpt-debug-section').last().after(responseHtml);
    }
    
    /**
     * Error Response 정보 표시
     */
    function displayErrorInfo(xhr, status, error) {
        let errorHtml = '<div class="gpt-debug-section">';
        errorHtml += '<h5>❌ Error Response 정보</h5>';
        errorHtml += '<div class="gpt-debug-content">';
        errorHtml += '<div><strong>Status:</strong> ' + status + '</div>';
        errorHtml += '<div><strong>Error:</strong> ' + error + '</div>';
        errorHtml += '<div><strong>Response Code:</strong> ' + xhr.status + '</div>';
        
        if (xhr.responseJSON) {
            errorHtml += '<div><strong>Response Data:</strong></div>';
            errorHtml += '<pre>' + JSON.stringify(xhr.responseJSON, null, 2) + '</pre>';
        }
        
        if (xhr.responseText) {
            errorHtml += '<div><strong>Response Text:</strong></div>';
            errorHtml += '<pre>' + xhr.responseText + '</pre>';
        }
        
        errorHtml += '</div></div>';
        
        // Error 정보를 Request 정보 아래에 추가
        $('.gpt-debug-section').last().after(errorHtml);
    }
    
    /**
     * 생성된 댓글 표시
     */
    function displayGeneratedComment(comment) {
        // 유니코드 이스케이프 시퀀스를 UTF-8로 변환
        const decodedComment = decodeUnicode(comment);
        
        // 실제 댓글 내용만 표시 (HTML 태그 제거)
        const cleanComment = $('<div>').html(decodedComment).text();
        
        // textarea에 값 설정 (편집 가능)
        $('#gpt-response-text').val(cleanComment);
        $('#gpt-response-content').show();
        
        // 댓글창에 넣기 버튼 활성화
        $('#gpt-insert-btn').prop('disabled', false);
        
        // textarea에 포커스
        $('#gpt-response-text').focus();
        
        // 디버그용: 원본과 변환된 내용 비교
        console.log('원본 댓글:', comment);
        console.log('UTF-8 변환된 댓글:', decodedComment);
        console.log('정리된 댓글:', cleanComment);
    }
    
    /**
     * 유니코드 이스케이프 시퀀스를 UTF-8로 변환
     */
    function decodeUnicode(text) {
        if (typeof text !== 'string') {
            return text;
        }
        
        // \uXXXX 형태의 유니코드 이스케이프 시퀀스를 UTF-8로 변환
        return text.replace(/\\u([0-9a-fA-F]{4})/g, function(match, hex) {
            return String.fromCharCode(parseInt(hex, 16));
        });
    }
    
    /**
     * 댓글을 textarea에 주입
     */
    function insertCommentToTextarea() {
        // textarea에서 현재 편집된 댓글 내용 가져오기
        const commentText = $('#gpt-response-text').val();
        
        if (!commentText || commentText.trim() === '') {
            showError('주입할 댓글이 없습니다.');
            return;
        }
        
        // 전역 함수 호출 (Injector 클래스에서 정의됨)
        if (typeof window.gptInsertComment === 'function') {
            const success = window.gptInsertComment(commentText.trim());
            if (success) {
                showSuccess('댓글이 댓글창에 주입되었습니다.');
            }
        } else {
            showError('댓글 주입 기능을 사용할 수 없습니다.');
        }
    }
    
    /**
     * 에러 메시지 표시
     */
    function showError(message) {
        // 기존 메시지 제거
        $('.gpt-error, .gpt-success').remove();
        
        // 에러 메시지 추가
        const errorHtml = '<div class="gpt-error">' + message + '</div>';
        $('#gpt-chat-response').prepend(errorHtml);
        
        // 5초 후 자동 제거
        setTimeout(function() {
            $('.gpt-error').fadeOut(function() {
                $(this).remove();
            });
        }, 5000);
    }
    
    /**
     * 성공 메시지 표시
     */
    function showSuccess(message) {
        // 기존 메시지 제거
        $('.gpt-error, .gpt-success').remove();
        
        // 성공 메시지 추가
        const successHtml = '<div class="gpt-success">' + message + '</div>';
        $('#gpt-chat-response').prepend(successHtml);
        
        // 5초 후 자동 제거
        setTimeout(function() {
            $('.gpt-success').fadeOut(function() {
                $(this).remove();
            });
        }, 5000);
    }
    
    /**
     * 로딩 스피너 표시/숨김
     */
    function showLoading(show) {
        if (show) {
            $('#gpt-generate-btn').html('<span class="gpt-loading-spinner"></span> 생성 중...');
        } else {
            $('#gpt-generate-btn').text('생성하기');
        }
    }
    
    /**
     * 유틸리티 함수: 텍스트 길이 제한
     */
    function truncateText(text, maxLength) {
        if (text.length <= maxLength) {
            return text;
        }
        return text.substring(0, maxLength) + '...';
    }
    
    /**
     * 유틸리티 함수: HTML 이스케이프
     */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    /**
     * 디버그 로깅
     */
    function debugLog(message, data) {
        if (typeof console !== 'undefined' && console.log) {
            console.log('[GPT Comment Agent]', message, data);
        }
    }
    
    // 전역 함수로 노출 (다른 스크립트에서 사용할 수 있도록)
    window.GPTCommentAgent = {
        open: openGPTAgent,
        close: closeGPTAgent,
        generate: generateComment,
        insert: insertCommentToTextarea
    };
    
})(jQuery);
