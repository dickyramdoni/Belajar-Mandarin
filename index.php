<?php
session_start();

// Initialize chat history
if (!isset($_SESSION['chat_history'])) {
    $_SESSION['chat_history'] = [];
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'chat') {
        $userMessage = trim($_POST['message'] ?? '');
        $level = $_POST['level'] ?? 'beginner';
        
        if (!empty($userMessage)) {
            // Add to history
            $_SESSION['chat_history'][] = ['role' => 'user', 'content' => $userMessage];
            
            // Generate AI response using Claude API
            $response = callClaudeAPI($_SESSION['chat_history'], $level);
            
            $_SESSION['chat_history'][] = ['role' => 'assistant', 'content' => $response];
            
            echo json_encode(['success' => true, 'response' => $response]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Empty message']);
        }
        exit;
    }
    
    if ($_POST['action'] === 'translate') {
        $text = trim($_POST['text'] ?? '');
        $direction = $_POST['direction'] ?? 'to_chinese';
        
        if (!empty($text)) {
            $result = translateText($text, $direction);
            echo json_encode(['success' => true, 'result' => $result]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Empty text']);
        }
        exit;
    }
    
    if ($_POST['action'] === 'clear_chat') {
        $_SESSION['chat_history'] = [];
        echo json_encode(['success' => true]);
        exit;
    }
}

function callClaudeAPI($chatHistory, $level) {
    $apiKey = 'YOUR_CLAUDE_API_KEY'; // Replace with actual key
    
    $levelInstructions = [
        'beginner' => 'The student is a COMPLETE BEGINNER. Use very simple vocabulary, explain everything in English and Indonesian, provide pinyin for ALL Chinese characters, give very basic sentences (greetings, numbers, colors, family). Use format: Chinese (汉字) + Pinyin + Indonesian/English meaning.',
        'elementary' => 'The student is at ELEMENTARY level (HSK 1-2). Use basic daily conversation topics. Always provide pinyin. Mix Chinese and simple explanations. Topics: shopping, food, directions, time.',
        'intermediate' => 'The student is at INTERMEDIATE level (HSK 3-4). Use more complex sentences. Provide pinyin for new words only. Introduce grammar patterns, measure words, and common idioms.',
        'advanced' => 'The student is at ADVANCED level (HSK 5-6). Use complex grammar, chengyu (成语), formal and informal speech. Minimal pinyin. Discuss culture, business, literature.',
        'expert' => 'The student is at EXPERT level. Use native-level Chinese. Discuss classical Chinese (文言文), regional dialects, advanced literature, professional/academic topics.'
    ];
    
    $systemPrompt = "You are 小明 (Xiao Ming), a friendly and encouraging Chinese language tutor. " . 
        ($levelInstructions[$level] ?? $levelInstructions['beginner']) . 
        " Always be warm, patient, and encouraging. Correct mistakes gently. When teaching new words, use this format where applicable: 汉字 (Pinyin) = meaning. Keep responses conversational and engaging. Add cultural notes when relevant.";
    
    $messages = [];
    foreach ($chatHistory as $msg) {
        $messages[] = ['role' => $msg['role'], 'content' => $msg['content']];
    }
    
    $payload = [
        'model' => 'claude-sonnet-4-5-20250929',
        'max_tokens' => 1000,
        'system' => $systemPrompt,
        'messages' => $messages
    ];
    
    $ch = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'x-api-key: ' . $apiKey,
        'anthropic-version: 2023-06-01'
    ]);
    
    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $data = json_decode($result, true);
        return $data['content'][0]['text'] ?? 'Sorry, I could not generate a response.';
    }
    
    // Fallback demo responses
    return getDemoResponse($chatHistory[count($chatHistory)-1]['content'] ?? '', $level);
}

function translateText($text, $direction) {
    $apiKey = 'YOUR_CLAUDE_API_KEY'; // Replace with actual key
    
    if ($direction === 'to_chinese') {
        $prompt = "Translate this text to Mandarin Chinese. Provide: 1) The Chinese translation (汉字), 2) The Pinyin romanization, 3) A literal word-by-word breakdown. Text: \"$text\"";
    } else {
        $prompt = "Translate this Chinese text to Indonesian and English. If it has pinyin, include it. Provide natural translation and explain any interesting grammar or cultural notes. Text: \"$text\"";
    }
    
    $payload = [
        'model' => 'claude-sonnet-4-5-20250929',
        'max_tokens' => 800,
        'messages' => [['role' => 'user', 'content' => $prompt]]
    ];
    
    $ch = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'x-api-key: ' . $apiKey,
        'anthropic-version: 2023-06-01'
    ]);
    
    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $data = json_decode($result, true);
        return $data['content'][0]['text'] ?? 'Translation failed.';
    }
    
    // Fallback
    return getDemoTranslation($text, $direction);
}

function getDemoResponse($userMessage, $level) {
    $msg = strtolower($userMessage);
    
    $responses = [
        'beginner' => [
            'default' => "你好！(Nǐ hǎo!) = Hello!\n\nGreat to meet you! Let's start learning Mandarin together. 😊\n\n**Today's first words:**\n• 你好 (Nǐ hǎo) = Hello\n• 谢谢 (Xièxie) = Thank you  \n• 我 (Wǒ) = I / Me\n• 是 (Shì) = Is / Am / Are\n\n**Try saying:** 我是学生 (Wǒ shì xuéshēng) = I am a student!\n\nWhat's your name? 你叫什么名字？(Nǐ jiào shénme míngzì?)",
            'hello' => "太棒了！(Tài bàng le!) = Excellent!\n\nYou said hello! 🎉\n\n**Let's learn greetings:**\n• 你好 (Nǐ hǎo) = Hello (to one person)\n• 你们好 (Nǐmen hǎo) = Hello (to many people)\n• 早上好 (Zǎoshang hǎo) = Good morning\n• 晚上好 (Wǎnshang hǎo) = Good evening\n• 再见 (Zàijiàn) = Goodbye\n\nTry responding: 你好，我很高兴认识你！\n(Nǐ hǎo, wǒ hěn gāoxìng rènshi nǐ!)\n= Hello, nice to meet you!",
        ],
        'intermediate' => [
            'default' => "好的！让我们继续学习。(Hǎo de! Ràng wǒmen jìxù xuéxí.) = OK! Let's continue learning.\n\n**Today's grammar: 把 (bǎ) construction**\nUsed to emphasize what happens to an object:\n\n• 我把书放在桌子上。\n(Wǒ bǎ shū fàng zài zhuōzi shàng.)\n= I put the book on the table.\n\n• 他把门关上了。\n(Tā bǎ mén guān shàng le.)\n= He closed the door.\n\n**Practice:** Tell me what you did today using 把!",
        ]
    ];
    
    $levelResponses = $responses[$level] ?? $responses['beginner'];
    
    foreach (['hello', 'hi', 'halo', 'nihao', '你好'] as $greeting) {
        if (strpos($msg, $greeting) !== false) {
            return $levelResponses['hello'] ?? $levelResponses['default'];
        }
    }
    
    return $levelResponses['default'];
}

function getDemoTranslation($text, $direction) {
    if ($direction === 'to_chinese') {
        return "**Terjemahan ke Mandarin:**\n\n汉字: 你好，很高兴认识你\nPinyin: Nǐ hǎo, hěn gāoxìng rènshi nǐ\nArti: Hello, nice to meet you\n\n**Catatan:** API key belum dikonfigurasi. Silakan tambahkan API key Claude Anda untuk terjemahan akurat.\n\n*Contoh untuk: \"$text\"*";
    } else {
        return "**Terjemahan ke Indonesia/Inggris:**\n\nTeks: $text\nIndonesia: Halo, senang bertemu dengan Anda\nEnglish: Hello, nice to meet you\n\n**Catatan:** API key belum dikonfigurasi. Silakan tambahkan API key Claude Anda untuk terjemahan akurat.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>华语学堂 · Belajar Mandarin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+SC:wght@400;700;900&family=Noto+Sans+SC:wght@300;400;500;700&family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --red: #C0392B;
            --red-deep: #922B21;
            --red-light: #E74C3C;
            --gold: #D4AF37;
            --gold-light: #F0D060;
            --ink: #1A1008;
            --paper: #FDF6E8;
            --paper-warm: #FAF0D0;
            --stone: #8B7355;
            --mist: #F5EDD8;
            --shadow: rgba(26,16,8,0.15);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--paper);
            color: var(--ink);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* ── BACKGROUND PATTERN ── */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image: 
                radial-gradient(circle at 20% 20%, rgba(192,57,43,0.04) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(212,175,55,0.05) 0%, transparent 50%);
            pointer-events: none;
            z-index: 0;
        }

        /* ── HEADER ── */
        header {
            background: linear-gradient(135deg, var(--red-deep) 0%, var(--red) 60%, #E8524A 100%);
            padding: 0;
            position: relative;
            overflow: hidden;
        }

        header::before {
            content: '福';
            position: absolute;
            font-family: 'Noto Serif SC', serif;
            font-size: 280px;
            font-weight: 900;
            color: rgba(255,255,255,0.04);
            right: -30px;
            top: -40px;
            line-height: 1;
            pointer-events: none;
        }

        header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, transparent, var(--gold), var(--gold-light), var(--gold), transparent);
        }

        .header-inner {
            max-width: 1200px;
            margin: 0 auto;
            padding: 28px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
            z-index: 1;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .logo-char {
            font-family: 'Noto Serif SC', serif;
            font-size: 52px;
            font-weight: 900;
            color: white;
            line-height: 1;
            text-shadow: 0 4px 20px rgba(0,0,0,0.3);
            animation: float 4s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }

        .logo-text h1 {
            font-family: 'Playfair Display', serif;
            font-size: 26px;
            font-weight: 900;
            color: white;
            letter-spacing: 0.5px;
        }

        .logo-text p {
            font-size: 12px;
            color: rgba(255,255,255,0.75);
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-top: 2px;
        }

        /* ── LEVEL SELECTOR ── */
        .level-bar {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .level-label {
            font-size: 11px;
            color: rgba(255,255,255,0.7);
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-right: 4px;
        }

        .level-btn {
            padding: 6px 14px;
            border-radius: 20px;
            border: 1.5px solid rgba(255,255,255,0.3);
            background: transparent;
            color: rgba(255,255,255,0.8);
            font-size: 12px;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            transition: all 0.2s;
        }

        .level-btn:hover { border-color: var(--gold); color: var(--gold); }
        .level-btn.active {
            background: var(--gold);
            border-color: var(--gold);
            color: var(--red-deep);
            font-weight: 700;
        }

        /* ── MAIN LAYOUT ── */
        .main-wrap {
            max-width: 1200px;
            margin: 0 auto;
            padding: 32px 24px;
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 28px;
            position: relative;
            z-index: 1;
        }

        /* ── SECTION CARDS ── */
        .card {
            background: white;
            border-radius: 20px;
            border: 1px solid rgba(212,175,55,0.2);
            box-shadow: 0 4px 30px var(--shadow);
            overflow: hidden;
        }

        .card-header {
            padding: 20px 24px 16px;
            border-bottom: 1px solid rgba(212,175,55,0.15);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .card-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--red), var(--red-light));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .card-title {
            font-family: 'Noto Serif SC', serif;
            font-size: 17px;
            font-weight: 700;
            color: var(--ink);
        }

        .card-subtitle {
            font-size: 12px;
            color: var(--stone);
            margin-top: 2px;
        }

        /* ── CHAT SECTION ── */
        .chat-container { display: flex; flex-direction: column; height: 520px; }

        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 20px 24px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            scroll-behavior: smooth;
        }

        .chat-messages::-webkit-scrollbar { width: 4px; }
        .chat-messages::-webkit-scrollbar-thumb { background: rgba(192,57,43,0.2); border-radius: 2px; }

        .msg {
            display: flex;
            gap: 10px;
            animation: msgIn 0.3s ease-out;
        }

        @keyframes msgIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .msg.user { flex-direction: row-reverse; }

        .msg-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Noto Serif SC', serif;
            font-weight: 700;
            font-size: 16px;
            flex-shrink: 0;
        }

        .msg.bot .msg-avatar {
            background: linear-gradient(135deg, var(--red), var(--red-light));
            color: white;
        }

        .msg.user .msg-avatar {
            background: linear-gradient(135deg, var(--gold), var(--gold-light));
            color: var(--red-deep);
        }

        .msg-bubble {
            max-width: 75%;
            padding: 12px 16px;
            border-radius: 16px;
            font-size: 14px;
            line-height: 1.65;
            white-space: pre-wrap;
        }

        .msg.bot .msg-bubble {
            background: var(--mist);
            border-radius: 4px 16px 16px 16px;
            color: var(--ink);
            border: 1px solid rgba(212,175,55,0.2);
        }

        .msg.user .msg-bubble {
            background: linear-gradient(135deg, var(--red), var(--red-light));
            color: white;
            border-radius: 16px 4px 16px 16px;
        }

        .msg-bubble strong { font-weight: 700; }
        .msg-bubble .pinyin { color: var(--stone); font-style: italic; }

        /* TTS button inside bot messages */
        .tts-inline-btn {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: rgba(192,57,43,0.1);
            border: 1px solid rgba(192,57,43,0.25);
            color: var(--red);
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            cursor: pointer;
            margin: 6px 2px 0;
            transition: all 0.2s;
        }
        .tts-inline-btn:hover { background: var(--red); color: white; }

        /* Chat Input */
        .chat-input-area {
            padding: 16px 20px;
            border-top: 1px solid rgba(212,175,55,0.15);
            display: flex;
            gap: 10px;
            align-items: flex-end;
        }

        .chat-input {
            flex: 1;
            border: 1.5px solid rgba(212,175,55,0.3);
            border-radius: 12px;
            padding: 10px 16px;
            font-size: 14px;
            font-family: 'DM Sans', sans-serif;
            color: var(--ink);
            background: var(--paper);
            resize: none;
            min-height: 44px;
            max-height: 120px;
            transition: border-color 0.2s;
            outline: none;
        }

        .chat-input:focus { border-color: var(--red); }

        .btn-send {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--red), var(--red-light));
            border: none;
            color: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.15s, box-shadow 0.15s;
            box-shadow: 0 4px 12px rgba(192,57,43,0.35);
        }

        .btn-send:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(192,57,43,0.45); }
        .btn-send:active { transform: translateY(0); }

        .btn-send svg { width: 18px; height: 18px; }

        .btn-clear-chat {
            padding: 6px 14px;
            border-radius: 8px;
            background: transparent;
            border: 1px solid rgba(192,57,43,0.3);
            color: var(--red);
            font-size: 12px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-clear-chat:hover { background: rgba(192,57,43,0.08); }

        /* ── RIGHT SIDEBAR ── */
        .sidebar { display: flex; flex-direction: column; gap: 24px; }

        /* ── TRANSLATOR ── */
        .translator-body { padding: 20px 24px; }

        .translate-tabs {
            display: flex;
            gap: 0;
            margin-bottom: 16px;
            border-radius: 10px;
            overflow: hidden;
            border: 1.5px solid rgba(212,175,55,0.3);
        }

        .translate-tab {
            flex: 1;
            padding: 8px;
            border: none;
            background: transparent;
            font-size: 12px;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            transition: all 0.2s;
            color: var(--stone);
        }

        .translate-tab.active {
            background: var(--red);
            color: white;
            font-weight: 600;
        }

        .translate-input {
            width: 100%;
            border: 1.5px solid rgba(212,175,55,0.3);
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 14px;
            font-family: 'DM Sans', sans-serif;
            color: var(--ink);
            background: var(--paper);
            resize: vertical;
            min-height: 80px;
            outline: none;
            transition: border-color 0.2s;
        }

        .translate-input:focus { border-color: var(--red); }

        .btn-translate {
            width: 100%;
            margin-top: 12px;
            padding: 11px;
            background: linear-gradient(135deg, var(--red), var(--red-light));
            border: none;
            border-radius: 10px;
            color: white;
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            box-shadow: 0 4px 12px rgba(192,57,43,0.3);
        }

        .btn-translate:hover { opacity: 0.92; transform: translateY(-1px); }

        .translate-result {
            margin-top: 14px;
            padding: 14px;
            background: var(--mist);
            border-radius: 10px;
            border: 1px solid rgba(212,175,55,0.25);
            font-size: 13.5px;
            line-height: 1.7;
            color: var(--ink);
            white-space: pre-wrap;
            display: none;
        }

        .translate-result.show { display: block; animation: msgIn 0.3s ease; }

        /* ── TTS PANEL ── */
        .tts-body { padding: 20px 24px; }

        .tts-input-wrap {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .tts-input {
            flex: 1;
            border: 1.5px solid rgba(212,175,55,0.3);
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 16px;
            font-family: 'Noto Sans SC', sans-serif;
            color: var(--ink);
            background: var(--paper);
            outline: none;
            transition: border-color 0.2s;
        }

        .tts-input:focus { border-color: var(--red); }

        .btn-speak {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--gold), var(--gold-light));
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            transition: all 0.2s;
            box-shadow: 0 4px 12px rgba(212,175,55,0.4);
        }

        .btn-speak:hover { transform: scale(1.08); box-shadow: 0 6px 18px rgba(212,175,55,0.5); }
        .btn-speak.speaking { animation: pulse 0.8s ease infinite; }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        .tts-hints {
            margin-top: 14px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .tts-hint-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 14px;
            background: var(--mist);
            border-radius: 10px;
            border: 1px solid rgba(212,175,55,0.2);
        }

        .tts-hint-text {
            display: flex;
            flex-direction: column;
        }

        .tts-char {
            font-family: 'Noto Sans SC', sans-serif;
            font-size: 18px;
            font-weight: 700;
            color: var(--ink);
        }

        .tts-pinyin {
            font-size: 11px;
            color: var(--stone);
            font-style: italic;
        }

        .tts-meaning {
            font-size: 11px;
            color: var(--stone);
        }

        .btn-mini-speak {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: linear-gradient(135deg, var(--red), var(--red-light));
            border: none;
            color: white;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-mini-speak:hover { transform: scale(1.1); }

        /* ── VOCABULARY PANEL ── */
        .vocab-body { padding: 16px 24px 20px; }

        .vocab-level-tabs {
            display: flex;
            gap: 6px;
            margin-bottom: 14px;
            flex-wrap: wrap;
        }

        .vocab-tab {
            padding: 5px 12px;
            border-radius: 20px;
            border: 1.5px solid rgba(212,175,55,0.3);
            background: transparent;
            color: var(--stone);
            font-size: 11px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .vocab-tab:hover, .vocab-tab.active {
            background: var(--red);
            border-color: var(--red);
            color: white;
        }

        .vocab-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        .vocab-item {
            padding: 10px 12px;
            background: var(--mist);
            border-radius: 10px;
            border: 1px solid rgba(212,175,55,0.2);
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .vocab-item:hover { background: rgba(192,57,43,0.08); border-color: rgba(192,57,43,0.3); }

        .vocab-item-text .vi-char {
            font-family: 'Noto Sans SC', sans-serif;
            font-size: 20px;
            font-weight: 700;
            color: var(--ink);
            line-height: 1.2;
        }

        .vocab-item-text .vi-pinyin {
            font-size: 11px;
            color: var(--stone);
            font-style: italic;
        }

        .vocab-item-text .vi-meaning {
            font-size: 11px;
            color: var(--stone);
            margin-top: 1px;
        }

        .vocab-speak-btn {
            width: 28px;
            height: 28px;
            border-radius: 7px;
            background: transparent;
            border: 1px solid rgba(192,57,43,0.3);
            color: var(--red);
            font-size: 12px;
            cursor: pointer;
            transition: all 0.2s;
            flex-shrink: 0;
        }

        .vocab-speak-btn:hover { background: var(--red); color: white; }

        /* ── TYPING INDICATOR ── */
        .typing-indicator {
            display: none;
            align-items: center;
            gap: 10px;
        }

        .typing-indicator.show { display: flex; }

        .typing-dots {
            display: flex;
            gap: 4px;
            padding: 12px 16px;
            background: var(--mist);
            border-radius: 4px 16px 16px 16px;
            border: 1px solid rgba(212,175,55,0.2);
        }

        .typing-dots span {
            width: 6px;
            height: 6px;
            background: var(--stone);
            border-radius: 50%;
            animation: typing 1.2s ease infinite;
        }

        .typing-dots span:nth-child(2) { animation-delay: 0.2s; }
        .typing-dots span:nth-child(3) { animation-delay: 0.4s; }

        @keyframes typing {
            0%, 60%, 100% { opacity: 0.3; transform: scale(0.8); }
            30% { opacity: 1; transform: scale(1); }
        }

        /* ── LOADING SPINNER ── */
        .spinner {
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255,255,255,0.4);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
            display: inline-block;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        /* ── NOTIFICATION TOAST ── */
        .toast {
            position: fixed;
            bottom: 28px;
            right: 28px;
            background: var(--ink);
            color: white;
            padding: 12px 20px;
            border-radius: 12px;
            font-size: 13px;
            z-index: 9999;
            opacity: 0;
            transform: translateY(10px);
            transition: all 0.3s;
            pointer-events: none;
        }

        .toast.show { opacity: 1; transform: translateY(0); }

        /* ── RESPONSIVE ── */
        @media (max-width: 900px) {
            .main-wrap { grid-template-columns: 1fr; }
            .header-inner { flex-direction: column; gap: 16px; align-items: flex-start; }
            .level-bar { flex-wrap: wrap; }
        }
    </style>
</head>
<body>

<!-- ── HEADER ── -->
<header>
    <div class="header-inner">
        <div class="logo">
            <div class="logo-char">学</div>
            <div class="logo-text">
                <h1>华语学堂</h1>
                <p>Belajar Mandarin · Basic to Expert</p>
            </div>
        </div>
        <div class="level-bar">
            <span class="level-label">Level:</span>
            <button class="level-btn active" data-level="beginner">🌱 Pemula</button>
            <button class="level-btn" data-level="elementary">📘 Dasar</button>
            <button class="level-btn" data-level="intermediate">⚡ Menengah</button>
            <button class="level-btn" data-level="advanced">🔥 Lanjut</button>
            <button class="level-btn" data-level="expert">👑 Expert</button>
        </div>
    </div>
</header>

<!-- ── MAIN ── -->
<div class="main-wrap">

    <!-- LEFT: CHAT -->
    <div>
        <div class="card">
            <div class="card-header">
                <div class="card-icon">💬</div>
                <div>
                    <div class="card-title">小明老师 · Tutor AI</div>
                    <div class="card-subtitle" id="level-desc">Lawan bicara AI yang sabar dan menyenangkan — Level: Pemula</div>
                </div>
                <div style="margin-left:auto">
                    <button class="btn-clear-chat" onclick="clearChat()">🗑 Bersihkan</button>
                </div>
            </div>
            <div class="chat-container">
                <div class="chat-messages" id="chatMessages">
                    <div class="msg bot">
                        <div class="msg-avatar">明</div>
                        <div class="msg-bubble">你好！(Nǐ hǎo!) 👋

Saya 小明 (Xiǎo Míng), tutor Mandarin AI kamu! 

Selamat datang di 华语学堂! Mari belajar Mandarin bersama dari nol hingga mahir.

<strong>Mulai dari mana?</strong>
• Ketik "halo" untuk belajar sapaan
• Ketik "angka" untuk belajar 1-10
• Ketik "warna" untuk belajar warna
• Atau tanya apa saja dalam bahasa Indonesia!

<button class="tts-inline-btn" onclick="speakText('你好，我是小明老师，很高兴认识你！')">🔊 Dengar Ucapan</button></div>
                    </div>
                </div>
                <div class="typing-indicator" id="typingIndicator">
                    <div class="msg-avatar" style="background: linear-gradient(135deg, var(--red), var(--red-light)); color: white; width:36px; height:36px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-family:'Noto Serif SC', serif; font-weight:700; font-size:16px; flex-shrink:0;">明</div>
                    <div class="typing-dots">
                        <span></span><span></span><span></span>
                    </div>
                </div>
                <div class="chat-input-area">
                    <textarea class="chat-input" id="chatInput" placeholder="Ketik pesan atau kata dalam Mandarin/Indonesia..." rows="1"></textarea>
                    <button class="btn-send" onclick="sendMessage()" title="Kirim">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="22" y1="2" x2="11" y2="13"></line>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- RIGHT: SIDEBAR -->
    <div class="sidebar">

        <!-- TRANSLATOR -->
        <div class="card">
            <div class="card-header">
                <div class="card-icon">🔄</div>
                <div>
                    <div class="card-title">Terjemahan</div>
                    <div class="card-subtitle">Indonesia ↔ 中文</div>
                </div>
            </div>
            <div class="translator-body">
                <div class="translate-tabs">
                    <button class="translate-tab active" data-dir="to_chinese" onclick="setTransDir('to_chinese', this)">🇮🇩→🇨🇳 ke Mandarin</button>
                    <button class="translate-tab" data-dir="to_indo" onclick="setTransDir('to_indo', this)">🇨🇳→🇮🇩 ke Indonesia</button>
                </div>
                <textarea class="translate-input" id="translateInput" placeholder="Ketik teks untuk diterjemahkan..."></textarea>
                <button class="btn-translate" onclick="doTranslate()">✨ Terjemahkan</button>
                <div class="translate-result" id="translateResult"></div>
            </div>
        </div>

        <!-- TTS -->
        <div class="card">
            <div class="card-header">
                <div class="card-icon">🔊</div>
                <div>
                    <div class="card-title">Text to Speech</div>
                    <div class="card-subtitle">Dengar ucapan Mandarin yang tepat</div>
                </div>
            </div>
            <div class="tts-body">
                <div class="tts-input-wrap">
                    <input class="tts-input" id="ttsInput" type="text" placeholder="输入中文... (ketik Mandarin)" value="你好世界" />
                    <button class="btn-speak" id="speakMainBtn" onclick="speakFromInput()" title="Dengar">🔊</button>
                </div>
                <div class="tts-hints">
                    <div style="font-size:11px; color: var(--stone); text-transform: uppercase; letter-spacing:1px; margin-bottom:4px;">Kata-kata umum:</div>
                    <?php
                    $commonWords = [
                        ['char'=>'你好','pinyin'=>'Nǐ hǎo','meaning'=>'Halo'],
                        ['char'=>'谢谢','pinyin'=>'Xièxie','meaning'=>'Terima kasih'],
                        ['char'=>'再见','pinyin'=>'Zàijiàn','meaning'=>'Sampai jumpa'],
                        ['char'=>'对不起','pinyin'=>'Duìbuqǐ','meaning'=>'Maaf'],
                        ['char'=>'没关系','pinyin'=>'Méiguānxi','meaning'=>'Tidak apa-apa'],
                        ['char'=>'我爱你','pinyin'=>'Wǒ ài nǐ','meaning'=>'Aku cinta kamu'],
                    ];
                    foreach ($commonWords as $w): ?>
                    <div class="tts-hint-item">
                        <div class="tts-hint-text">
                            <span class="tts-char"><?= $w['char'] ?></span>
                            <span class="tts-pinyin"><?= $w['pinyin'] ?></span>
                            <span class="tts-meaning"><?= $w['meaning'] ?></span>
                        </div>
                        <button class="btn-mini-speak" onclick="speakText('<?= $w['char'] ?>')" title="Dengar">🔊</button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- VOCABULARY -->
        <div class="card">
            <div class="card-header">
                <div class="card-icon">📚</div>
                <div>
                    <div class="card-title">Kosakata</div>
                    <div class="card-subtitle">Klik untuk dengar pengucapan</div>
                </div>
            </div>
            <div class="vocab-body">
                <div class="vocab-level-tabs">
                    <button class="vocab-tab active" onclick="showVocab('greetings', this)">Sapaan</button>
                    <button class="vocab-tab" onclick="showVocab('numbers', this)">Angka</button>
                    <button class="vocab-tab" onclick="showVocab('food', this)">Makanan</button>
                    <button class="vocab-tab" onclick="showVocab('colors', this)">Warna</button>
                </div>
                <div class="vocab-grid" id="vocabGrid"></div>
            </div>
        </div>

    </div>
</div>

<!-- TOAST -->
<div class="toast" id="toast"></div>

<script>
// ── DATA ──
const vocabData = {
    greetings: [
        {char:'你好',pinyin:'Nǐ hǎo',meaning:'Halo'},
        {char:'早上好',pinyin:'Zǎoshang hǎo',meaning:'Selamat pagi'},
        {char:'晚上好',pinyin:'Wǎnshang hǎo',meaning:'Selamat malam'},
        {char:'再见',pinyin:'Zàijiàn',meaning:'Sampai jumpa'},
        {char:'谢谢',pinyin:'Xièxie',meaning:'Terima kasih'},
        {char:'对不起',pinyin:'Duìbuqǐ',meaning:'Maaf'},
        {char:'没关系',pinyin:'Méiguānxi',meaning:'Tidak apa-apa'},
        {char:'请',pinyin:'Qǐng',meaning:'Tolong / Silakan'},
    ],
    numbers: [
        {char:'一',pinyin:'Yī',meaning:'Satu'},
        {char:'二',pinyin:'Èr',meaning:'Dua'},
        {char:'三',pinyin:'Sān',meaning:'Tiga'},
        {char:'四',pinyin:'Sì',meaning:'Empat'},
        {char:'五',pinyin:'Wǔ',meaning:'Lima'},
        {char:'六',pinyin:'Liù',meaning:'Enam'},
        {char:'七',pinyin:'Qī',meaning:'Tujuh'},
        {char:'八',pinyin:'Bā',meaning:'Delapan'},
    ],
    food: [
        {char:'米饭',pinyin:'Mǐfàn',meaning:'Nasi'},
        {char:'面条',pinyin:'Miàntiáo',meaning:'Mie'},
        {char:'鸡肉',pinyin:'Jīròu',meaning:'Ayam'},
        {char:'鱼',pinyin:'Yú',meaning:'Ikan'},
        {char:'水',pinyin:'Shuǐ',meaning:'Air'},
        {char:'茶',pinyin:'Chá',meaning:'Teh'},
        {char:'咖啡',pinyin:'Kāfēi',meaning:'Kopi'},
        {char:'好吃',pinyin:'Hǎochī',meaning:'Enak'},
    ],
    colors: [
        {char:'红色',pinyin:'Hóngsè',meaning:'Merah'},
        {char:'蓝色',pinyin:'Lánsè',meaning:'Biru'},
        {char:'绿色',pinyin:'Lǜsè',meaning:'Hijau'},
        {char:'黄色',pinyin:'Huángsè',meaning:'Kuning'},
        {char:'白色',pinyin:'Báisè',meaning:'Putih'},
        {char:'黑色',pinyin:'Hēisè',meaning:'Hitam'},
        {char:'橙色',pinyin:'Chéngsè',meaning:'Oranye'},
        {char:'粉色',pinyin:'Fěnsè',meaning:'Pink'},
    ]
};

// ── STATE ──
let currentLevel = 'beginner';
let translateDir = 'to_chinese';

const levelDescs = {
    beginner: 'Level: Pemula — Sapaan, angka, kosakata dasar',
    elementary: 'Level: Dasar — Percakapan sehari-hari sederhana',
    intermediate: 'Level: Menengah — Grammar, struktur kalimat',
    advanced: 'Level: Lanjut — Idiom, chengyu, ekspresi kompleks',
    expert: 'Level: Expert — Native-level, bahasa formal & sastra'
};

// ── INIT ──
document.addEventListener('DOMContentLoaded', () => {
    showVocab('greetings');
    setupChatInput();
});

// ── LEVEL ──
document.querySelectorAll('.level-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.level-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        currentLevel = this.dataset.level;
        document.getElementById('level-desc').textContent = levelDescs[currentLevel];
        showToast('Level diubah ke: ' + this.textContent);
    });
});

// ── CHAT ──
function setupChatInput() {
    const input = document.getElementById('chatInput');
    input.addEventListener('keydown', e => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });
    input.addEventListener('input', () => {
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 120) + 'px';
    });
}

async function sendMessage() {
    const input = document.getElementById('chatInput');
    const text = input.value.trim();
    if (!text) return;

    addMessage('user', text);
    input.value = '';
    input.style.height = 'auto';

    showTyping(true);

    try {
        const res = await fetch('', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: new URLSearchParams({action:'chat', message: text, level: currentLevel})
        });
        const data = await res.json();
        showTyping(false);
        if (data.success) {
            addMessage('bot', data.response);
        } else {
            addMessage('bot', '⚠️ Terjadi kesalahan. Coba lagi.');
        }
    } catch (e) {
        showTyping(false);
        addMessage('bot', '⚠️ Koneksi gagal. Pastikan server PHP berjalan.');
    }
}

function addMessage(role, text) {
    const messages = document.getElementById('chatMessages');
    const div = document.createElement('div');
    div.className = `msg ${role}`;

    const avatar = document.createElement('div');
    avatar.className = 'msg-avatar';
    avatar.textContent = role === 'bot' ? '明' : '你';

    const bubble = document.createElement('div');
    bubble.className = 'msg-bubble';

    // Format text — extract Chinese chars and add TTS button
    let formatted = escapeHtml(text);
    formatted = formatted.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
    
    // Detect Chinese segments and make them speakable
    const chineseRegex = /([\u4e00-\u9fff，。！？、：；""''（）【】《》]{2,})/g;
    const matches = [...new Set(text.match(chineseRegex) || [])].slice(0,3);
    
    bubble.innerHTML = formatted;

    if (role === 'bot' && matches.length > 0) {
        const btnsDiv = document.createElement('div');
        btnsDiv.style.marginTop = '8px';
        btnsDiv.style.display = 'flex';
        btnsDiv.style.flexWrap = 'wrap';
        btnsDiv.style.gap = '4px';
        
        matches.slice(0,2).forEach(m => {
            const btn = document.createElement('button');
            btn.className = 'tts-inline-btn';
            btn.innerHTML = `🔊 ${m}`;
            btn.onclick = () => speakText(m);
            btnsDiv.appendChild(btn);
        });
        bubble.appendChild(btnsDiv);
    }

    div.appendChild(avatar);
    div.appendChild(bubble);
    messages.appendChild(div);
    messages.scrollTop = messages.scrollHeight;
}

function escapeHtml(text) {
    return text.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

function showTyping(show) {
    document.getElementById('typingIndicator').classList.toggle('show', show);
    if (show) document.getElementById('chatMessages').scrollTop = 999999;
}

async function clearChat() {
    await fetch('', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body: new URLSearchParams({action:'clear_chat'})
    });
    document.getElementById('chatMessages').innerHTML = `
        <div class="msg bot">
            <div class="msg-avatar">明</div>
            <div class="msg-bubble">Chat dibersihkan! 🧹\n\n你好！(Nǐ hǎo!) Saya siap membantu kamu belajar Mandarin lagi. Mau mulai dari mana?\n\n<button class="tts-inline-btn" onclick="speakText('你好，我们重新开始吧！')">🔊 Dengar</button></div>
        </div>`;
    showToast('Chat dibersihkan');
}

// ── TRANSLATE ──
function setTransDir(dir, el) {
    translateDir = dir;
    document.querySelectorAll('.translate-tab').forEach(t => t.classList.remove('active'));
    el.classList.add('active');
    document.getElementById('translateInput').placeholder = 
        dir === 'to_chinese' ? 'Ketik teks Indonesia...' : '输入中文...';
}

async function doTranslate() {
    const text = document.getElementById('translateInput').value.trim();
    if (!text) { showToast('Masukkan teks terlebih dahulu'); return; }

    const btn = document.querySelector('.btn-translate');
    btn.innerHTML = '<span class="spinner"></span> Menerjemahkan...';
    btn.disabled = true;

    try {
        const res = await fetch('', {
            method:'POST',
            headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body: new URLSearchParams({action:'translate', text, direction: translateDir})
        });
        const data = await res.json();
        const result = document.getElementById('translateResult');
        
        if (data.success) {
            result.textContent = data.result;
            result.classList.add('show');
        } else {
            result.textContent = '⚠️ Terjemahan gagal.';
            result.classList.add('show');
        }
    } catch (e) {
        document.getElementById('translateResult').textContent = '⚠️ Koneksi gagal.';
        document.getElementById('translateResult').classList.add('show');
    }

    btn.innerHTML = '✨ Terjemahkan';
    btn.disabled = false;
}

// ── TTS ──
function speakText(text) {
    if (!text) return;
    
    // Use Web Speech API
    if ('speechSynthesis' in window) {
        window.speechSynthesis.cancel();
        const utterance = new SpeechSynthesisUtterance(text);
        utterance.lang = 'zh-CN';
        utterance.rate = 0.85;
        utterance.pitch = 1.0;
        utterance.volume = 1.0;
        
        // Try to get Chinese voice
        const voices = window.speechSynthesis.getVoices();
        const chineseVoice = voices.find(v => v.lang.startsWith('zh'));
        if (chineseVoice) utterance.voice = chineseVoice;
        
        utterance.onstart = () => {
            document.getElementById('speakMainBtn').classList.add('speaking');
            showToast('🔊 Memutar: ' + text.substring(0,20) + (text.length > 20 ? '...' : ''));
        };
        utterance.onend = () => document.getElementById('speakMainBtn').classList.remove('speaking');
        utterance.onerror = () => { 
            showToast('⚠️ Browser tidak mendukung TTS. Coba Chrome/Edge.');
            document.getElementById('speakMainBtn').classList.remove('speaking');
        };
        
        window.speechSynthesis.speak(utterance);
    } else {
        showToast('⚠️ Browser tidak mendukung Text-to-Speech');
    }
}

function speakFromInput() {
    const text = document.getElementById('ttsInput').value.trim();
    if (!text) { showToast('Masukkan teks Mandarin terlebih dahulu'); return; }
    speakText(text);
}

// Load voices when available
if ('speechSynthesis' in window) {
    window.speechSynthesis.onvoiceschanged = () => window.speechSynthesis.getVoices();
}

// ── VOCAB ──
function showVocab(category, el) {
    if (e) {
        document.querySelectorAll('.vocab-tab').forEach(t => t.classList.remove('active'));
        e.classList.add('active');
    }
    
    const grid = document.getElementById('vocabGrid');
    const words = vocabData[category] || [];
    
    grid.innerHTML = words.map(w => `
        <div class="vocab-item" onclick="speakText('${w.char}')">
            <div class="vocab-item-text">
                <div class="vi-char">${w.char}</div>
                <div class="vi-pinyin">${w.pinyin}</div>
                <div class="vi-meaning">${w.meaning}</div>
            </div>
            <button class="vocab-speak-btn" onclick="event.stopPropagation(); speakText('${w.char}')">🔊</button>
        </div>
    `).join('');
}

// Fix showVocab to use correct parameter
function showVocab(category, el) {
    document.querySelectorAll('.vocab-tab').forEach(t => t.classList.remove('active'));
    if (el) el.classList.add('active');
    
    const grid = document.getElementById('vocabGrid');
    const words = vocabData[category] || [];
    
    grid.innerHTML = words.map(w => `
        <div class="vocab-item" onclick="speakText('${w.char}')">
            <div class="vocab-item-text">
                <div class="vi-char">${w.char}</div>
                <div class="vi-pinyin">${w.pinyin}</div>
                <div class="vi-meaning">${w.meaning}</div>
            </div>
            <button class="vocab-speak-btn" onclick="event.stopPropagation(); speakText('${w.char}')">🔊</button>
        </div>
    `).join('');
}

// ── TOAST ──
function showToast(msg, duration = 2500) {
    const toast = document.getElementById('toast');
    toast.textContent = msg;
    toast.classList.add('show');
    setTimeout(() => toast.classList.remove('show'), duration);
}
</script>
</body>
</html>
