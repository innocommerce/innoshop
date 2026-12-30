<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'mcp_service'            => 'MCP सेवा',
    'mcp_service_desc'       => 'स्टोर डेटा (उत्पाद, ऑर्डर, स्टॉक, बिक्री आंकड़े) को Claude और Cursor जैसे MCP क्लाइंट्स को उजागर करता है। डिफ़ॉल्ट रूप से केवल पढ़ने के लिए, एडमिन टोकन आवश्यक है।',
    'enable_mcp'             => 'MCP एंडपॉइंट सक्षम करें',
    'enable_mcp_write'       => 'राइट ऑपरेशन की अनुमति दें',
    'write_hint'             => 'बंद होने पर, बाहरी AI केवल क्वेरी कर सकता है। चालू होने पर, राइट टूल्स (उत्पाद बनाना/अपडेट करना, ऑर्डर स्थिति बदलना, शिप करना) उजागर होते हैं।',
    'endpoint_url'           => 'एंडपॉइंट URL',
    'auth_header'            => 'प्रमाणीकरण',
    'token_hint'             => 'अपना टोकन कॉपी करने के लिए <a href=":url">खाता → API टोकन</a> खोलें, फिर इसे Bearer टोकन के रूप में पास करें।',
    'usage_title'            => 'उपयोग कैसे करें',
    'usage_cursor'           => 'Cursor: इसे ~/.cursor/mcp.json में जोड़ें (या सेटिंग्स → MCP → Add new server):',
    'usage_claude_code'      => 'Claude Code: यह कमांड चलाएँ:',
    'enable_mcp_hint'        => 'एडमिन असिस्टेंट के लिए पैनल एंडपॉइंट /mcp। यह पूरे स्टोर को उजागर करता है।',
    'enable_mcp_seller'      => 'मर्चेंट MCP एंडपॉइंट सक्षम करें',
    'enable_mcp_seller_hint' => 'दुकान मालिक को समर्पित MCP टोकन के साथ अपने डेटा तक पहुँचने देता है। डिफ़ॉल्ट रूप से बंद; अपरिवर्तित छोड़ने पर यह ऊपर के स्विच का पालन करता है।',
    'admin_endpoint_url'     => 'एडमिन एंडपॉइंट URL',
    'seller_endpoint_url'    => 'मर्चेंट एंडपॉइंट URL',
    'seller_endpoint_hint'   => 'दुकान मालिक मर्चेंट सेंटर के "MCP एक्सेस" पेज पर टोकन जारी करता है।',
];
