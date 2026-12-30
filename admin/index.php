<?php
require_once '../config/config.php';

if (!isAdmin()) {
    @header('Location: ../index.php');
    exit;
}

$pageTitle = 'Админ панель';

$db = getDBConnection();

// Статистика
$stmt = $db->query("SELECT COUNT(*) as count FROM users");
$totalUsers = $stmt->fetch()['count'];

$stmt = $db->query("SELECT COUNT(*) as count FROM info_requests");
$totalRequests = $stmt->fetch()['count'];

$stmt = $db->query("SELECT COUNT(*) as count FROM services WHERE is_active = 1");
$activeServices = $stmt->fetch()['count'];

// Получаем все услуги для редактирования
$stmt = $db->query("SELECT s.*, c.CategoryName FROM services s LEFT JOIN category c ON s.CategoryID = c.id ORDER BY s.id");
$services = $stmt->fetchAll();

// Получаем все запросы
$stmt = $db->query("
    SELECT ir.*, u.email, u.first_name, u.last_name, s.name as service_name
    FROM info_requests ir
    LEFT JOIN users u ON ir.user_id = u.id
    LEFT JOIN services s ON ir.service_id = s.id
    ORDER BY ir.created_at DESC
");
$requests = $stmt->fetchAll();

// Получаем всех пользователей для чата
$stmt = $db->query("SELECT * FROM users WHERE role = 'user' ORDER BY first_name, last_name");
$users = $stmt->fetchAll();

// Получаем все категории для выбора при добавлении услуги
$stmt = $db->query("SELECT * FROM category ORDER BY id");
$categories = $stmt->fetchAll();

$adminUser = getCurrentUser();

require_once 'header.php';
?>

<div class="container my-5">
    <h1 class="text-center mb-5">Админ панель</h1>
    
    <!-- Статистика -->
    <div class="admin-stats mb-5">
        <div class="stat-card">
            <div class="stat-value"><?php echo $totalUsers; ?></div>
            <div class="stat-label">Всего пользователей</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?php echo $totalRequests; ?></div>
            <div class="stat-label">Всего запросов</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?php echo $activeServices; ?></div>
            <div class="stat-label">Активных услуг</div>
        </div>
    </div>
    
    <!-- Управление услугами -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="info-card">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3 class="mb-0">Управление услугами</h3>
                    <button class="btn btn-primary" onclick="openAddServiceModal()">
                        <i class="fas fa-plus"></i> Добавить услугу
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Название</th>
                                <th>Категория</th>
                                <th>Цена</th>
                                <th>Описание</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($services as $service): ?>
                                <tr>
                                    <td><?php echo $service['id']; ?></td>
                                    <td><?php echo escape($service['name']); ?></td>
                                    <td><?php echo escape($service['CategoryName']); ?></td>
                                    <td><?php echo number_format($service['price'], 0, ',', ' '); ?> ₽</td>
                                    <td><?php echo escape(substr($service['description'], 0, 50)); ?>...</td>
                                    <td>
                                        <span class="badge bg-<?php echo $service['is_active'] ? 'success' : 'danger'; ?>">
                                            <?php echo $service['is_active'] ? 'Активна' : 'Неактивна'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <button class="btn btn-sm btn-primary" onclick="editService(<?php echo $service['id']; ?>)">
                                                <i class="fas fa-edit"></i> Редактировать
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="deleteService(<?php echo $service['id']; ?>, '<?php echo escape($service['name']); ?>')">
                                                <i class="fas fa-trash"></i> Удалить
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Запросы пользователей -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="info-card">
                <h3 class="mb-4">Запросы пользователей</h3>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Email</th>
                                <th>Имя</th>
                                <th>Услуга</th>
                                <th>Сообщение</th>
                                <th>Дата</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($requests)): ?>
                                <tr>
                                    <td colspan="6" class="text-center">Запросов пока нет</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($requests as $request): ?>
                                    <tr>
                                        <td><?php echo $request['id']; ?></td>
                                        <td><?php echo escape($request['email']); ?></td>
                                        <td><?php echo escape($request['first_name'] . ' ' . $request['last_name']); ?></td>
                                        <td><?php echo escape($request['service_name']); ?></td>
                                        <td><?php echo escape($request['user_message']); ?></td>
                                        <td><?php echo date('d.m.Y H:i', strtotime($request['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Чат с пользователями -->
    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="info-card">
                <h4 class="mb-3">Выберите пользователя</h4>
                <div class="mb-3">
                    <input type="text" class="form-control" id="searchUser" placeholder="Поиск по имени/фамилии...">
                </div>
                <div class="user-list" style="max-height: 400px; overflow-y: auto;">
                    <?php foreach ($users as $user): ?>
                        <div class="user-item p-2 mb-2 border rounded cursor-pointer" 
                             onclick="selectUser(<?php echo $user['id']; ?>, '<?php echo escape($user['first_name'] . ' ' . $user['last_name']); ?>')">
                            <?php echo escape($user['first_name'] . ' ' . $user['last_name']); ?><br>
                            <small class="text-muted"><?php echo escape($user['email']); ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="chat-container">
                <h4 id="selectedUserName" class="mb-3">Выберите пользователя для чата</h4>
                <div class="chat-messages" id="adminChatMessages">
                    <!-- Сообщения будут загружены через AJAX -->
                </div>
                <div class="chat-input-area" id="chatInputArea" style="display: none;">
                    <input type="hidden" id="selectedUserId">
                    <input type="text" class="form-control" id="adminChatMessage" placeholder="Введите ваше сообщение...">
                    <button class="btn btn-primary" id="sendAdminMessageBtn">
                        <i class="fas fa-paper-plane"></i> Отправить
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Модальное окно для добавления услуги -->
<div class="modal fade" id="addServiceModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="color: white;">Добавить услугу</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addServiceForm">
                    <div class="mb-3">
                        <label class="form-label">Название: <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="addServiceName" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Категория: <span class="text-danger">*</span></label>
                        <select class="form-select" id="addServiceCategory" required>
                            <option value="">Выберите категорию</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo escape($category['CategoryName']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Описание: <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="addServiceDescription" rows="4" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Цена: <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="addServicePrice" step="0.01" min="0" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Статус:</label>
                        <select class="form-select" id="addServiceStatus">
                            <option value="1">Активна</option>
                            <option value="0">Неактивна</option>
                        </select>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Добавить услугу</button>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Модальное окно для редактирования услуги -->
<div class="modal fade" id="editServiceModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="color: white;">Редактировать услугу</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editServiceForm">
                    <input type="hidden" id="serviceId">
                    <div class="mb-3">
                        <label class="form-label">Название: <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="serviceName" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Категория: <span class="text-danger">*</span></label>
                        <select class="form-select" id="serviceCategory" required>
                            <option value="">Выберите категорию</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo escape($category['CategoryName']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Описание: <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="serviceDescription" rows="4" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Цена: <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="servicePrice" step="0.01" min="0" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Статус:</label>
                        <select class="form-select" id="serviceStatus">
                            <option value="1">Активна</option>
                            <option value="0">Неактивна</option>
                        </select>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Поиск пользователей
document.getElementById('searchUser').addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase();
    const userItems = document.querySelectorAll('.user-item');
    
    userItems.forEach(item => {
        const text = item.textContent.toLowerCase();
        item.style.display = text.includes(searchTerm) ? 'block' : 'none';
    });
});

// Выбор пользователя
function selectUser(userId, userName) {
    document.getElementById('selectedUserId').value = userId;
    document.getElementById('selectedUserName').textContent = 'Чат с: ' + userName;
    document.getElementById('chatInputArea').style.display = 'flex';
    
    // Сбрасываем список ID сообщений для нового пользователя
    if (!adminLastMessageIds[userId]) {
        adminLastMessageIds[userId] = [];
    }
    if (!adminAnimatedMessageIds[userId]) {
        adminAnimatedMessageIds[userId] = new Set();
    }
    
    // Убираем выделение у всех пользователей
    document.querySelectorAll('.user-item').forEach(item => {
        item.style.background = '';
    });
    
    // Выделяем выбранного пользователя
    event.currentTarget.style.background = '#e8f5e9';
    
    loadAdminChatMessages(userId, true); // true = skip animation при первой загрузке
    
    // Автообновление чата каждые 3 секунды
    if (window.chatInterval) {
        clearInterval(window.chatInterval);
    }
    window.chatInterval = setInterval(() => {
        loadAdminChatMessages(userId, false);
    }, 3000);
}

// Отправка сообщения от админа
document.getElementById('sendAdminMessageBtn').addEventListener('click', function() {
    sendAdminMessage();
});

document.getElementById('adminChatMessage').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        sendAdminMessage();
    }
});

function sendAdminMessage() {
    const userId = document.getElementById('selectedUserId').value;
    const message = document.getElementById('adminChatMessage').value.trim();
    
    if (!userId || !message) return;
    
    const formData = new FormData();
    formData.append('user_id', userId);
    formData.append('message', message);
    
    fetch('../api/send_chat_message.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('adminChatMessage').value = '';
            // При отправке загружаем с анимацией для нового сообщения
            loadAdminChatMessages(userId, false);
        } else {
            alert('Ошибка при отправке сообщения');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Произошла ошибка');
    });
}

let adminLastMessageIds = {};
let adminAnimatedMessageIds = {}; // Храним ID сообщений, которые уже были анимированы для каждого пользователя

function loadAdminChatMessages(userId, skipAnimation = false) {
    if (!adminLastMessageIds[userId]) {
        adminLastMessageIds[userId] = [];
    }
    if (!adminAnimatedMessageIds[userId]) {
        adminAnimatedMessageIds[userId] = new Set();
    }
    
    fetch(`../api/chat_messages.php?user_id=${userId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const chatMessages = document.getElementById('adminChatMessages');
                
                // Проверяем, находился ли админ внизу перед обновлением
                const wasAtBottom = chatMessages.scrollHeight - chatMessages.scrollTop - chatMessages.clientHeight < 100;
                
                const currentMessageIds = data.message_ids || [];
                
                // Определяем новые сообщения (которых не было в последнем списке)
                const newMessageIds = currentMessageIds.filter(id => !adminLastMessageIds[userId].includes(id));
                const hasNewMessages = newMessageIds.length > 0 && !skipAnimation;
                
                // Сохраняем текущую позицию прокрутки перед обновлением
                const oldScrollHeight = chatMessages.scrollHeight;
                
                chatMessages.innerHTML = data.messages;
                
                // Восстанавливаем позицию прокрутки, если админ не был внизу
                if (!wasAtBottom && adminLastMessageIds[userId].length > 0) {
                    const newScrollHeight = chatMessages.scrollHeight;
                    const scrollDifference = newScrollHeight - oldScrollHeight;
                    chatMessages.scrollTop = chatMessages.scrollTop + scrollDifference;
                }
                
                // Добавляем анимацию только для действительно новых сообщений, которые еще не были анимированы
                if (hasNewMessages && adminLastMessageIds[userId].length > 0) {
                    newMessageIds.forEach(messageId => {
                        // Проверяем, не анимировали ли мы это сообщение уже
                        if (!adminAnimatedMessageIds[userId].has(messageId)) {
                            const messageElement = chatMessages.querySelector(`[data-message-id="${messageId}"]`);
                            if (messageElement) {
                                messageElement.classList.add('new-message');
                                adminAnimatedMessageIds[userId].add(messageId);
                                setTimeout(() => {
                                    messageElement.classList.remove('new-message');
                                }, 300);
                            }
                        }
                    });
                }
                
                // Прокручиваем вниз только если админ был внизу или это новые сообщения
                if (wasAtBottom || (hasNewMessages && !skipAnimation)) {
                    setTimeout(() => {
                        chatMessages.scrollTop = chatMessages.scrollHeight;
                    }, 50);
                }
                
                adminLastMessageIds[userId] = currentMessageIds;
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

// Отслеживаем прокрутку админа
document.addEventListener('DOMContentLoaded', function() {
    const chatMessages = document.getElementById('adminChatMessages');
    if (chatMessages) {
        chatMessages.addEventListener('scroll', function() {
            // Можно добавить логику отслеживания прокрутки, если нужно
        });
    }
});

// Открытие модального окна для добавления услуги
function openAddServiceModal() {
    document.getElementById('addServiceForm').reset();
    const modal = new bootstrap.Modal(document.getElementById('addServiceModal'));
    modal.show();
}

// Добавление услуги
document.getElementById('addServiceForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData();
    formData.append('name', document.getElementById('addServiceName').value);
    formData.append('category_id', document.getElementById('addServiceCategory').value);
    formData.append('description', document.getElementById('addServiceDescription').value);
    formData.append('price', document.getElementById('addServicePrice').value);
    formData.append('is_active', document.getElementById('addServiceStatus').value);
    
    fetch('../api/add_service.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Услуга успешно добавлена!');
            bootstrap.Modal.getInstance(document.getElementById('addServiceModal')).hide();
            location.reload();
        } else {
            alert('Ошибка: ' + (data.message || 'Не удалось добавить услугу'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Произошла ошибка');
    });
});

// Редактирование услуги
function editService(serviceId) {
    fetch(`../api/get_service.php?id=${serviceId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const service = data.service;
                document.getElementById('serviceId').value = service.id;
                document.getElementById('serviceName').value = service.name;
                document.getElementById('serviceCategory').value = service.CategoryID;
                document.getElementById('serviceDescription').value = service.description;
                document.getElementById('servicePrice').value = service.price;
                document.getElementById('serviceStatus').value = service.is_active;
                
                const modal = new bootstrap.Modal(document.getElementById('editServiceModal'));
                modal.show();
            } else {
                alert('Ошибка при загрузке услуги');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Произошла ошибка');
        });
}

// Удаление услуги
function deleteService(serviceId, serviceName) {
    if (!confirm(`Вы уверены, что хотите удалить услугу "${serviceName}"?\n\nЭто действие нельзя отменить!`)) {
        return;
    }
    
    const formData = new FormData();
    formData.append('id', serviceId);
    
    fetch('../api/delete_service.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Услуга успешно удалена!');
            location.reload();
        } else {
            alert('Ошибка: ' + (data.message || 'Не удалось удалить услугу'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Произошла ошибка');
    });
}

document.getElementById('editServiceForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData();
    formData.append('id', document.getElementById('serviceId').value);
    formData.append('name', document.getElementById('serviceName').value);
    formData.append('category_id', document.getElementById('serviceCategory').value);
    formData.append('description', document.getElementById('serviceDescription').value);
    formData.append('price', document.getElementById('servicePrice').value);
    formData.append('is_active', document.getElementById('serviceStatus').value);
    
    fetch('../api/update_service.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Услуга успешно обновлена!');
            bootstrap.Modal.getInstance(document.getElementById('editServiceModal')).hide();
            location.reload();
        } else {
            alert('Ошибка: ' + (data.message || 'Не удалось обновить услугу'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Произошла ошибка');
    });
});
</script>

<style>
.cursor-pointer {
    cursor: pointer;
}

.user-item:hover {
    background: #f0f0f0 !important;
}
</style>

<?php require_once 'footer.php'; ?>

