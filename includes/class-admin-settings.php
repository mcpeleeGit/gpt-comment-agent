<?php
namespace GPTCommentAgent;

class Admin_Settings {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'init_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
    }
    
    /**
     * 관리자 메뉴 추가
     */
    public function add_admin_menu() {
        add_options_page(
            'GPT Comment Agent 설정',
            'GPT Comment Agent',
            'manage_options',
            'gpt-comment-agent',
            array($this, 'render_settings_page')
        );
    }
    
    /**
     * 설정 초기화
     */
    public function init_settings() {
        register_setting('gpt_comment_agent_options', 'gpt_comment_agent_enabled');
        register_setting('gpt_comment_agent_options', 'gpt_comment_agent_openai_api_key', array($this, 'sanitize_api_key'));
        register_setting('gpt_comment_agent_options', 'gpt_comment_agent_model');
        register_setting('gpt_comment_agent_options', 'gpt_comment_agent_tone');
        register_setting('gpt_comment_agent_options', 'gpt_comment_agent_max_tokens', array($this, 'sanitize_max_tokens'));
        
        add_settings_section(
            'gpt_comment_agent_main',
            '기본 설정',
            array($this, 'render_main_section'),
            'gpt-comment-agent'
        );
        
        add_settings_field(
            'gpt_comment_agent_enabled',
            '플러그인 활성화',
            array($this, 'render_enabled_field'),
            'gpt-comment-agent',
            'gpt_comment_agent_main'
        );
        
        add_settings_field(
            'gpt_comment_agent_openai_api_key',
            'OpenAI API Key',
            array($this, 'render_api_key_field'),
            'gpt-comment-agent',
            'gpt_comment_agent_main'
        );
        
        add_settings_field(
            'gpt_comment_agent_model',
            'GPT 모델',
            array($this, 'render_model_field'),
            'gpt-comment-agent',
            'gpt_comment_agent_main'
        );
        
        add_settings_field(
            'gpt_comment_agent_tone',
            '기본 톤',
            array($this, 'render_tone_field'),
            'gpt-comment-agent',
            'gpt_comment_agent_main'
        );
        
        add_settings_field(
            'gpt_comment_agent_max_tokens',
            '최대 토큰 수',
            array($this, 'render_max_tokens_field'),
            'gpt-comment-agent',
            'gpt_comment_agent_main'
        );
    }
    
    /**
     * 설정 페이지 렌더링
     */
    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1>GPT Comment Agent 설정</h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('gpt_comment_agent_options');
                do_settings_sections('gpt-comment-agent');
                submit_button();
                ?>
            </form>
            
            <div class="gpt-agent-settings-info">
                <h3>사용법</h3>
                <ol>
                    <li>플러그인을 활성화하고 OpenAI API Key를 입력하세요.</li>
                    <li>게시글 편집 화면에서 우하단의 "GPT Agent" 버튼을 클릭하세요.</li>
                    <li>팝업에서 원하는 프롬프트를 입력하거나 템플릿을 선택하세요.</li>
                    <li>생성된 댓글 초안을 "댓글창에 넣기" 버튼으로 주입하세요.</li>
                </ol>
            </div>
        </div>
        <?php
    }
    
    /**
     * 메인 섹션 설명
     */
    public function render_main_section() {
        echo '<p>GPT Comment Agent의 기본 설정을 구성하세요.</p>';
    }
    
    /**
     * 활성화 필드 렌더링
     */
    public function render_enabled_field() {
        $enabled = get_option('gpt_comment_agent_enabled', '0');
        ?>
        <label>
            <input type="checkbox" name="gpt_comment_agent_enabled" value="1" <?php checked('1', $enabled); ?> />
            GPT Comment Agent 활성화
        </label>
        <?php
    }
    
    /**
     * API Key 필드 렌더링
     */
    public function render_api_key_field() {
        $api_key = get_option('gpt_comment_agent_openai_api_key', '');
        ?>
        <input type="password" name="gpt_comment_agent_openai_api_key" value="<?php echo esc_attr($api_key); ?>" class="regular-text" />
        <p class="description">OpenAI API Key를 입력하세요. <a href="https://platform.openai.com/api-keys" target="_blank">API Key 발급받기</a></p>
        <?php
    }
    
    /**
     * 모델 필드 렌더링
     */
    public function render_model_field() {
        $model = get_option('gpt_comment_agent_model', 'gpt-5-mini');
        $models = array(
            'gpt-5' => 'GPT-5 (최신, 정확함)',
            'gpt-5-mini' => 'GPT-5 Mini (균형, 추천)',
            'gpt-5-nano' => 'GPT-5 Nano (빠름, 저렴)'
        );
        ?>
        <select name="gpt_comment_agent_model">
            <?php foreach ($models as $value => $label) : ?>
                <option value="<?php echo esc_attr($value); ?>" <?php selected($model, $value); ?>>
                    <?php echo esc_html($label); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php
    }
    
    /**
     * 톤 필드 렌더링
     */
    public function render_tone_field() {
        $tone = get_option('gpt_comment_agent_tone', 'professional');
        $tones = array(
            'professional' => '전문적',
            'friendly' => '친근함',
            'formal' => '공식적',
            'casual' => '일상적',
            'enthusiastic' => '열정적'
        );
        ?>
        <select name="gpt_comment_agent_tone">
            <?php foreach ($tones as $value => $label) : ?>
                <option value="<?php echo esc_attr($value); ?>" <?php selected($tone, $value); ?>>
                    <?php echo esc_html($label); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php
    }
    
    /**
     * 최대 토큰 수 필드 렌더링
     */
    public function render_max_tokens_field() {
        $max_tokens = get_option('gpt_comment_agent_max_tokens', '150');
        ?>
        <input type="number" name="gpt_comment_agent_max_tokens" value="<?php echo esc_attr($max_tokens); ?>" min="50" max="500" />
        <p class="description">생성할 댓글의 최대 길이 (50-500 토큰)</p>
        <?php
    }
    
    /**
     * API Key 검증
     */
    public function sanitize_api_key($input) {
        if (empty($input)) {
            add_settings_error('gpt_comment_agent_openai_api_key', 'api_key_empty', 'OpenAI API Key는 필수입니다.');
            return get_option('gpt_comment_agent_openai_api_key', '');
        }
        
        // API Key 형식 검증 (sk- 또는 sk-proj-로 시작하는지)
        if (!preg_match('/^sk-[\w-]{32,}$|^sk-proj-[\w-]{32,}$/', $input)) {
            add_settings_error('gpt_comment_agent_openai_api_key', 'api_key_invalid', '올바른 OpenAI API Key 형식이 아닙니다.');
            return get_option('gpt_comment_agent_openai_api_key', '');
        }
        
        return sanitize_text_field($input);
    }
    
    /**
     * 최대 토큰 수 검증
     */
    public function sanitize_max_tokens($input) {
        $input = intval($input);
        if ($input < 50 || $input > 500) {
            add_settings_error('gpt_comment_agent_max_tokens', 'max_tokens_invalid', '최대 토큰 수는 50-500 사이여야 합니다.');
            return get_option('gpt_comment_agent_max_tokens', '150');
        }
        return $input;
    }
    
    /**
     * 관리자 스크립트 로딩
     */
    public function enqueue_admin_scripts($hook) {
        if ($hook !== 'settings_page_gpt-comment-agent') {
            return;
        }
        
        wp_enqueue_style('gpt-comment-agent-admin', GPT_COMMENT_AGENT_PLUGIN_URL . 'assets/admin.css', array(), GPT_COMMENT_AGENT_VERSION);
        wp_enqueue_script('gpt-comment-agent-admin', GPT_COMMENT_AGENT_PLUGIN_URL . 'assets/admin.js', array('jquery'), GPT_COMMENT_AGENT_VERSION, true);
    }
}
