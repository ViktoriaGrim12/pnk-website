<?php
require_once 'config/config.php';

if (!isLoggedIn() || isAdmin()) {
    @header('Location: index.php');
    exit;
}

$pageTitle = 'Личный кабинет';

$user = getCurrentUser();

require_once 'includes/header.php';
?>

<div class="container my-5">
    <h1 class="text-center mb-5">Личный кабинет</h1>
    
    <div class="row">
        <div class="col-md-4 mb-4" style="opacity: 1; transform: none;">
            <div class="info-card">
                <h3 class="mb-4">Личная информация</h3>
                <div class="mb-3">
                    <strong>Имя:</strong><br>
                    <?php echo escape($user['first_name']); ?>
                </div>
                <div class="mb-3">
                    <strong>Фамилия:</strong><br>
                    <?php echo escape($user['last_name']); ?>
                </div>
                <div class="mb-3">
                    <strong>Email:</strong><br>
                    <?php echo escape($user['email']); ?>
                </div>
                <div class="mb-3">
                    <strong>Телефон:</strong><br>
                    <?php echo escape($user['phone'] ?: 'Не указан'); ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-8" style="opacity: 1; transform: none;">
            <div class="chat-container">
                <h4 class="mb-3">Чат с администратором</h4>
                <div class="chat-messages" id="chatMessages">
                    <!-- Сообщения будут загружены через AJAX -->
                </div>
                <div class="chat-input-area">
                    <input type="text" class="form-control" id="chatMessage" placeholder="Введите ваше сообщение...">
                    <button class="btn btn-primary" id="sendMessageBtn">
                        <i class="fas fa-paper-plane"></i> Отправить
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const userId = <?php echo $user['id']; ?>;

// Загружаем сообщения при загрузке страницы (без анимации)
loadChatMessages(userId, true);

// Автообновление каждые 3 секунды
setInterval(() => {
    loadChatMessages(userId, false);
}, 3000);

// Отправка сообщения
document.getElementById('sendMessageBtn').addEventListener('click', function() {
    sendMessage(userId);
});

document.getElementById('chatMessage').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        sendMessage(userId);
    }
});

function sendMessage(userId) {
    const message = document.getElementById('chatMessage').value.trim();
    if (!message) return;
    
    const formData = new FormData();
    formData.append('user_id', userId);
    formData.append('message', message);
    
    fetch('api/send_chat_message.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('chatMessage').value = '';
            // При отправке загружаем с анимацией для нового сообщения
            loadChatMessages(userId, false);
        } else {
            alert('Ошибка при отправке сообщения');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Произошла ошибка');
    });
}

let lastMessageIds = [];
let animatedMessageIds = new Set(); // Храним ID сообщений, которые уже были анимированы
let userScrollingUp = false; // Флаг: прокручивает ли пользователь чат вверх
let lastScrollTop = 0;
let savedScrollPosition = null; // Сохраненная позиция прокрутки

function loadChatMessages(userId, skipAnimation = false) {
    fetch(`api/chat_messages.php?user_id=${userId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const chatMessages = document.getElementById('chatMessages');
                
                // Сохраняем текущую позицию прокрутки и высоту перед обновлением
                const oldScrollTop = chatMessages.scrollTop;
                const oldScrollHeight = chatMessages.scrollHeight;
                const oldClientHeight = chatMessages.clientHeight;
                
                // Проверяем, находился ли пользователь внизу (в пределах 200px от низа)
                const distanceFromBottom = oldScrollHeight - oldScrollTop - oldClientHeight;
                const wasAtBottom = distanceFromBottom < 200;
                
                const currentMessageIds = data.message_ids || [];
                
                // Определяем новые сообщения (которых не было в последнем списке)
                const newMessageIds = currentMessageIds.filter(id => !lastMessageIds.includes(id));
                const hasNewMessages = newMessageIds.length > 0 && !skipAnimation;
                
                // Сохраняем позицию последнего видимого сообщения
                let anchorMessageId = null;
                let anchorOffset = 0;
                
                if (!wasAtBottom && lastMessageIds.length > 0 && chatMessages.children.length > 0) {
                    // Находим первое видимое сообщение вверху окна
                    const messages = chatMessages.querySelectorAll('.message');
                    const scrollTop = chatMessages.scrollTop;
                    
                    for (let i = 0; i < messages.length; i++) {
                        const msg = messages[i];
                        const msgTop = msg.offsetTop;
                        
                        if (msgTop >= scrollTop) {
                            anchorMessageId = msg.getAttribute('data-message-id');
                            anchorOffset = msgTop - scrollTop;
                            break;
                        }
                    }
                    
                    // Если не нашли, берем последнее сообщение перед верхом
                    if (!anchorMessageId && messages.length > 0) {
                        for (let i = messages.length - 1; i >= 0; i--) {
                            const msg = messages[i];
                            const msgTop = msg.offsetTop;
                            if (msgTop < scrollTop) {
                                anchorMessageId = msg.getAttribute('data-message-id');
                                anchorOffset = msgTop - scrollTop;
                                break;
                            }
                        }
                    }
                }
                
                // Обновляем содержимое
                chatMessages.innerHTML = data.messages;
                
                // Восстанавливаем позицию прокрутки, если пользователь не был внизу
                if (!wasAtBottom && lastMessageIds.length > 0) {
                    // Используем двойной requestAnimationFrame для гарантии обновления DOM
                    requestAnimationFrame(() => {
                        requestAnimationFrame(() => {
                            if (anchorMessageId) {
                                const anchorElement = chatMessages.querySelector(`[data-message-id="${anchorMessageId}"]`);
                                if (anchorElement) {
                                    chatMessages.scrollTop = anchorElement.offsetTop - anchorOffset;
                                } else {
                                    // Fallback: восстанавливаем относительную позицию
                                    const newScrollHeight = chatMessages.scrollHeight;
                                    const heightDiff = newScrollHeight - oldScrollHeight;
                                    chatMessages.scrollTop = oldScrollTop + heightDiff;
                                }
                            } else {
                                // Восстанавливаем относительную позицию
                                const newScrollHeight = chatMessages.scrollHeight;
                                const heightDiff = newScrollHeight - oldScrollHeight;
                                chatMessages.scrollTop = oldScrollTop + heightDiff;
                            }
                        });
                    });
                }
                
                // Добавляем анимацию только для действительно новых сообщений
                if (hasNewMessages && lastMessageIds.length > 0) {
                    requestAnimationFrame(() => {
                        newMessageIds.forEach(messageId => {
                            if (!animatedMessageIds.has(messageId)) {
                                const messageElement = chatMessages.querySelector(`[data-message-id="${messageId}"]`);
                                if (messageElement) {
                                    messageElement.classList.add('new-message');
                                    animatedMessageIds.add(messageId);
                                    setTimeout(() => {
                                        messageElement.classList.remove('new-message');
                                    }, 300);
                                }
                            }
                        });
                    });
                }
                
                // Прокручиваем вниз ТОЛЬКО если пользователь был внизу
                if (wasAtBottom) {
                    requestAnimationFrame(() => {
                        requestAnimationFrame(() => {
                            chatMessages.scrollTop = chatMessages.scrollHeight;
                        });
                    });
                }
                
                lastMessageIds = currentMessageIds;
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

// Отслеживаем прокрутку пользователя
document.addEventListener('DOMContentLoaded', function() {
    const chatMessages = document.getElementById('chatMessages');
    if (chatMessages) {
        chatMessages.addEventListener('scroll', function() {
            lastScrollTop = this.scrollTop;
        }, { passive: true });
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>

