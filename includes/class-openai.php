<?php
namespace GPTCommentAgent;

class OpenAI {
    
    private $api_key;
    private $api_url = 'https://api.openai.com/v1/responses';
    private $model;
    private $max_tokens;
    
    public function __construct() {
        $this->api_key = get_option('gpt_comment_agent_openai_api_key', '');
        $this->model = get_option('gpt_comment_agent_model', 'gpt-5-mini');
        $this->max_tokens = get_option('gpt_comment_agent_max_tokens', '150');
    }
    
    /**
     * 댓글 생성
     */
    public function generate_comment($context, $prompt, $tone = 'professional') {
        if (empty($this->api_key)) {
            return new \WP_Error('api_key_missing', 'OpenAI API Key가 설정되지 않았습니다.');
        }
        
        // 컨텍스트를 GPT 프롬프트로 변환
        $context_text = $this->format_context($context);
        
        // 최종 프롬프트 구성
        $final_prompt = $this->build_final_prompt($context_text, $prompt, $tone);
        
        // OpenAI API 호출
        $response = $this->call_openai_api($final_prompt);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        return $response;
    }
    
    /**
     * 컨텍스트 포맷팅
     */
    private function format_context($context) {
        $context_obj = new Context();
        return $context_obj->format_for_gpt($context);
    }
    
    /**
     * 최종 프롬프트 구성
     */
    private function build_final_prompt($context, $user_prompt, $tone) {
        $tone_instructions = $this->get_tone_instructions($tone);
        
        $prompt = "당신은 WordPress 블로그의 운영자입니다. 다음 게시글에 대한 댓글을 작성해주세요.\n\n";
        $prompt .= "게시글 정보:\n{$context}\n\n";
        $prompt .= "사용자 요청: {$user_prompt}\n\n";
        $prompt .= "톤: {$tone_instructions}\n\n";
        $prompt .= "요구사항:\n";
        $prompt .= "1. 게시글 내용과 맥락에 맞는 댓글을 작성하세요.\n";
        $prompt .= "2. 자연스럽고 읽기 쉬운 한국어로 작성하세요.\n";
        $prompt .= "3. HTML 태그는 사용하지 마세요.\n";
        $prompt .= "4. 운영자로서 적절한 톤을 유지하세요.\n\n";
        $prompt .= "댓글:";
        
        return $prompt;
    }
    
    /**
     * 톤별 지시사항
     */
    private function get_tone_instructions($tone) {
        $tone_map = array(
            'professional' => '전문적이고 정중한 톤으로 작성하세요. 공식적이지만 친근합니다.',
            'friendly' => '친근하고 따뜻한 톤으로 작성하세요. 독자와의 거리를 좁힙니다.',
            'formal' => '공식적이고 격식있는 톤으로 작성하세요. 비즈니스 환경에 적합합니다.',
            'casual' => '일상적이고 편안한 톤으로 작성하세요. 친구와 대화하는 것처럼 자연스럽게.',
            'enthusiastic' => '열정적이고 에너지 넘치는 톤으로 작성하세요. 독자의 관심을 끌어냅니다.'
        );
        
        return isset($tone_map[$tone]) ? $tone_map[$tone] : $tone_map['professional'];
    }
    
    /**
     * OpenAI API 호출
     */
    private function call_openai_api($prompt) {
        $headers = array(
            'Authorization' => 'Bearer ' . $this->api_key,
            'Content-Type' => 'application/json'
        );
        
        $body = array(
            'model' => $this->model,
            'input' => $prompt
        );
        
        $args = array(
            'headers' => $headers,
            'body' => json_encode($body),
            'method' => 'POST',
            'timeout' => 30,
            'data_format' => 'body'
        );
        
        $response = wp_remote_post($this->api_url, $args);
        
        if (is_wp_error($response)) {
            return new \WP_Error('api_request_failed', 'OpenAI API 요청 실패: ' . $response->get_error_message());
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            $error_body = wp_remote_retrieve_body($response);
            $error_data = json_decode($error_body, true);
            
            $error_message = 'OpenAI API 오류';
            if (isset($error_data['error']['message'])) {
                $error_message .= ': ' . $error_data['error']['message'];
            }
            
            return new \WP_Error('api_error', $error_message, array('status' => $response_code));
        }
        
        $body = wp_remote_retrieve_body($response);
        error_log('OpenAI API 원본 응답: ' . $body);
        
        $data = json_decode($body, true);
        error_log('OpenAI API JSON 디코딩 결과: ' . print_r($data, true));
        
        // 디버그 로그 추가
        error_log('OpenAI API 응답 데이터: ' . print_r($data, true));
        
        // GPT-5 API의 새로운 응답 구조에서 text 값만 추출
        $comment = '';
        
        error_log('GPT Comment Agent: 응답 데이터 구조 분석 시작');
        error_log('GPT Comment Agent: 전체 응답 데이터: ' . print_r($data, true));
        error_log('GPT Comment Agent: 응답 데이터 타입: ' . gettype($data));
        error_log('GPT Comment Agent: 응답 데이터가 배열인가: ' . (is_array($data) ? 'YES' : 'NO'));
        
        if (is_array($data)) {
            error_log('GPT Comment Agent: 배열 길이: ' . count($data));
            foreach ($data as $index => $item) {
                error_log('GPT Comment Agent: data[' . $index . '] 타입: ' . gettype($item));
                error_log('GPT Comment Agent: data[' . $index . '] 내용: ' . print_r($item, true));
            }
        }
        
        // 실제 응답 구조에 맞춘 text 추출
        error_log('GPT Comment Agent: 실제 응답 구조에 맞춘 추출 시도 시작');
        
        // 방법 1: output[1]['content'][0]['text'] 경로 (실제 응답 구조)
        if (isset($data['output']) && is_array($data['output']) && 
            isset($data['output'][1]) && is_array($data['output'][1]) &&
            isset($data['output'][1]['type']) && $data['output'][1]['type'] === 'message' &&
            isset($data['output'][1]['status']) && $data['output'][1]['status'] === 'completed' &&
            isset($data['output'][1]['content']) && is_array($data['output'][1]['content']) &&
            isset($data['output'][1]['content'][0]) && is_array($data['output'][1]['content'][0]) &&
            isset($data['output'][1]['content'][0]['type']) && $data['output'][1]['content'][0]['type'] === 'output_text' &&
            isset($data['output'][1]['content'][0]['text'])) {
            
            $comment = trim($data['output'][1]['content'][0]['text']);
            error_log('GPT Comment Agent: 방법1 - output[1]에서 직접 추출 성공');
            error_log('GPT Comment Agent: 추출된 댓글: ' . $comment);
        }
        // 방법 2: output[0]['content'][0]['text'] 경로
        elseif (isset($data['output']) && is_array($data['output']) && 
                isset($data['output'][0]) && is_array($data['output'][0]) &&
                isset($data['output'][0]['type']) && $data['output'][0]['type'] === 'message' &&
                isset($data['output'][0]['status']) && $data['output'][0]['status'] === 'completed' &&
                isset($data['output'][0]['content']) && is_array($data['output'][0]['content']) &&
                isset($data['output'][0]['content'][0]) && is_array($data['output'][0]['content'][0]) &&
                isset($data['output'][0]['content'][0]['type']) && $data['output'][0]['content'][0]['type'] === 'output_text' &&
                isset($data['output'][0]['content'][0]['text'])) {
            
            $comment = trim($data['output'][0]['content'][0]['text']);
            error_log('GPT Comment Agent: 방법2 - output[0]에서 직접 추출 성공');
            error_log('GPT Comment Agent: 추출된 댓글: ' . $comment);
        }
        // 방법 3: 기존 방식 (하위 호환성)
        elseif (isset($data[1]['content'][0]['text'])) {
            $comment = trim($data[1]['content'][0]['text']);
            error_log('GPT Comment Agent: 방법3 - data[1]에서 직접 추출 성공');
            error_log('GPT Comment Agent: 추출된 댓글: ' . $comment);
        }
        // 방법 4: 일반적인 순회 방식
        else {
            error_log('GPT Comment Agent: 방법4 - 일반 순회 방식으로 추출 시도');
            
            // output 필드 내부 순회
            if (isset($data['output']) && is_array($data['output'])) {
                error_log('GPT Comment Agent: output 필드 내부 순회 시작');
                foreach ($data['output'] as $index => $item) {
                    error_log('GPT Comment Agent: output[' . $index . '] 처리 중');
                    error_log('GPT Comment Agent: output[' . $index . '] 타입: ' . (isset($item['type']) ? $item['type'] : 'N/A'));
                    error_log('GPT Comment Agent: output[' . $index . '] 상태: ' . (isset($item['status']) ? $item['status'] : 'N/A'));
                    
                    if (isset($item['type']) && $item['type'] === 'message' && 
                        isset($item['status']) && $item['status'] === 'completed') {
                        
                        error_log('GPT Comment Agent: 완료된 메시지 발견 - output[' . $index . ']');
                        
                        if (isset($item['content']) && is_array($item['content'])) {
                            error_log('GPT Comment Agent: content 배열 발견 - ' . count($item['content']) . '개 항목');
                            
                            foreach ($item['content'] as $content_index => $content_item) {
                                error_log('GPT Comment Agent: content 항목 ' . $content_index . ' - ' . print_r($content_item, true));
                                
                                if (isset($content_item['type']) && $content_item['type'] === 'output_text' && isset($content_item['text'])) {
                                    $comment = trim($content_item['text']);
                                    error_log('GPT Comment Agent: 방법4 - output 순회로 추출 성공');
                                    error_log('GPT Comment Agent: 추출된 댓글: ' . $comment);
                                    break 2;
                                }
                            }
                        }
                    }
                }
            }
            
            // 기존 data 배열 순회 (하위 호환성)
            if (empty($comment) && isset($data[0]) && is_array($data[0])) {
                error_log('GPT Comment Agent: 기존 data 배열 순회 시도');
                foreach ($data as $index => $item) {
                    if (isset($item['type']) && $item['type'] === 'message' && 
                        isset($item['status']) && $item['status'] === 'completed') {
                        
                        if (isset($item['content']) && is_array($item['content'])) {
                            foreach ($item['content'] as $content_item) {
                                if (isset($content_item['type']) && $content_item['type'] === 'output_text' && isset($content_item['text'])) {
                                    $comment = trim($content_item['text']);
                                    error_log('GPT Comment Agent: 방법4 - 기존 배열 순회로 추출 성공');
                                    error_log('GPT Comment Agent: 추출된 댓글: ' . $comment);
                                    break 2;
                                }
                            }
                        }
                    }
                }
            }
        }
        
        error_log('GPT Comment Agent: 최종 추출된 댓글: ' . ($comment ?: 'EMPTY'));
        
        // 마지막 수단: 정규식으로 text 필드 추출 시도
        if (empty($comment)) {
            error_log('GPT Comment Agent: 마지막 수단 - 정규식으로 추출 시도');
            $json_string = json_encode($data);
            if (preg_match('/"text"\s*:\s*"([^"]*(?:\\.[^"]*)*)"/', $json_string, $matches)) {
                $comment = trim($matches[1]);
                $comment = str_replace('\\n', "\n", $comment); // 줄바꿈 복원
                $comment = str_replace('\\"', '"', $comment); // 따옴표 복원
                error_log('GPT Comment Agent: 정규식으로 추출 성공 - ' . $comment);
            }
        }
        
        if (empty($comment)) {
            error_log('OpenAI API: 댓글 내용을 추출할 수 없음 - ' . print_r($data, true));
            return new \WP_Error('api_response_invalid', 'OpenAI API 응답에서 댓글 내용을 추출할 수 없습니다.');
        }
        
        // 유니코드 이스케이프 시퀀스를 UTF-8로 변환
        $comment = $this->convertUnicodeToUtf8($comment);
        
        // 최종 댓글 내용 로그
        error_log('OpenAI API: 최종 댓글 내용 (UTF-8) - ' . $comment);
        error_log('OpenAI API: 댓글 길이 - ' . strlen($comment));
        
        // 사용량 정보 저장 (선택사항) - 새로운 API 형식에 맞게 수정
        // $this->log_usage($data);
        
        return $comment;
    }
    
    /**
     * 유니코드 이스케이프 시퀀스를 UTF-8로 변환
     */
    private function convertUnicodeToUtf8($text) {
        // \uXXXX 형태의 유니코드 이스케이프 시퀀스를 UTF-8로 변환
        $text = preg_replace_callback('/\\\\u([0-9a-fA-F]{4})/', function($matches) {
            return mb_convert_encoding(pack('H*', $matches[1]), 'UTF-8', 'UCS-2BE');
        }, $text);
        
        // JSON 디코딩으로 한 번 더 변환 시도
        $decoded = json_decode('"' . $text . '"', true);
        if ($decoded !== null) {
            $text = $decoded;
        }
        
        return $text;
    }
    
    /**
     * API 사용량 로깅
     */
    private function log_usage($response_data) {
        if (isset($response_data['usage'])) {
            $usage = $response_data['usage'];
            $usage_log = get_option('gpt_comment_agent_usage_log', array());
            
            $current_date = date('Y-m-d');
            if (!isset($usage_log[$current_date])) {
                $usage_log[$current_date] = array(
                    'prompt_tokens' => 0,
                    'completion_tokens' => 0,
                    'total_tokens' => 0,
                    'requests' => 0
                );
            }
            
            $usage_log[$current_date]['prompt_tokens'] += $usage['prompt_tokens'];
            $usage_log[$current_date]['completion_tokens'] += $usage['completion_tokens'];
            $usage_log[$current_date]['total_tokens'] += $usage['total_tokens'];
            $usage_log[$current_date]['requests'] += 1;
            
            // 30일 이상 된 로그는 삭제
            $cutoff_date = date('Y-m-d', strtotime('-30 days'));
            foreach ($usage_log as $date => $data) {
                if ($date < $cutoff_date) {
                    unset($usage_log[$date]);
                }
            }
            
            update_option('gpt_comment_agent_usage_log', $usage_log);
        }
    }
    
    /**
     * 사용량 통계 조회
     */
    public function get_usage_stats($days = 30) {
        $usage_log = get_option('gpt_comment_agent_usage_log', array());
        $cutoff_date = date('Y-m-d', strtotime("-{$days} days"));
        
        $stats = array(
            'total_requests' => 0,
            'total_tokens' => 0,
            'daily_average' => 0,
            'cost_estimate' => 0
        );
        
        $valid_days = 0;
        foreach ($usage_log as $date => $data) {
            if ($date >= $cutoff_date) {
                $stats['total_requests'] += $data['requests'];
                $stats['total_tokens'] += $data['total_tokens'];
                $valid_days++;
            }
        }
        
        if ($valid_days > 0) {
            $stats['daily_average'] = round($stats['total_requests'] / $valid_days, 2);
        }
        
        // 비용 추정 (GPT-5-mini 기준)
        $stats['cost_estimate'] = round(($stats['total_tokens'] / 1000) * 0.001, 4);
        
        return $stats;
    }
}
