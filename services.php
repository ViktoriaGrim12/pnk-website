<?php
require_once 'config/config.php';

$pageTitle = 'Услуги';

$db = getDBConnection();

// Получаем все категории
$stmt = $db->query("SELECT * FROM category ORDER BY id");
$categories = $stmt->fetchAll();

// Получаем выбранную категорию из фильтра
$selectedCategory = isset($_GET['category']) ? (int)$_GET['category'] : 0;

// Получаем услуги (исключаем подкатегории - они хранятся отдельно)
if ($selectedCategory > 0) {
    $stmt = $db->prepare("SELECT * FROM services WHERE CategoryID = ? AND is_active = 1 ORDER BY name");
    $stmt->execute([$selectedCategory]);
} else {
    $stmt = $db->query("SELECT * FROM services WHERE is_active = 1 ORDER BY name");
}
$services = $stmt->fetchAll();

// Если выбрана категория, получаем её подкатегории для группировки
$subcategories = [];
$servicesBySubcategory = [];

if ($selectedCategory > 0) {
    // Получаем подкатегории для выбранной категории
    $stmt = $db->prepare("SELECT * FROM subcategories WHERE category_id = ? ORDER BY id");
    $stmt->execute([$selectedCategory]);
    $subcategories = $stmt->fetchAll();
    
    // Группируем услуги по подкатегориям (если название услуги совпадает с подкатегорией)
    // Но так как в БД нет прямой связи, просто отображаем услуги обычным списком
    // Подкатегории можно использовать как разделители/заголовки
}

require_once 'includes/header.php';
?>

<div class="container my-5">
    <h1 class="text-center mb-5">Наши услуги</h1>
    
    <!-- Фильтр по категориям -->
    <div class="filter-section">
        <h5 class="mb-3">Фильтр по категориям:</h5>
        <div class="d-flex flex-wrap gap-2">
            <a href="services.php" class="btn <?php echo $selectedCategory == 0 ? 'btn-primary' : 'btn-outline-primary'; ?>">
                Все категории
            </a>
            <?php foreach ($categories as $category): ?>
                <a href="services.php?category=<?php echo $category['id']; ?>" 
                   class="btn <?php echo $selectedCategory == $category['id'] ? 'btn-primary' : 'btn-outline-primary'; ?>">
                    <?php echo escape($category['CategoryName']); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Отображение услуг с группировкой по подкатегориям (если выбрана категория с подкатегориями) -->
    <?php if ($selectedCategory > 0 && !empty($subcategories)): ?>
        <!-- Показываем услуги сгруппированными по подкатегориям -->
        <?php foreach ($subcategories as $subcategory): ?>
            <div class="mb-5">
                <h3 class="mb-4" style="color: var(--primary-color); font-weight: 700; padding-bottom: 10px; border-bottom: 2px solid var(--primary-color);">
                    <?php echo escape($subcategory['SubCategoryName']); ?>
                </h3>
                <div class="row">
                    <?php 
                    // Фильтруем услуги, которые относятся к этой подкатегории
                    // Если название услуги содержит название подкатегории или начинается с него
                    $relatedServices = array_filter($services, function($service) use ($subcategory) {
                        return stripos($service['name'], $subcategory['SubCategoryName']) !== false || 
                               stripos($subcategory['SubCategoryName'], $service['name']) !== false ||
                               stripos($service['name'], explode(' ', $subcategory['SubCategoryName'])[0]) !== false;
                    });
                    
                    if (empty($relatedServices)):
                        // Если нет прямого совпадения, показываем сообщение
                        ?>
                        <div class="col-12">
                            <div class="alert alert-info">
                                <p class="mb-0">Услуги в данной подкатегории появятся скоро.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($relatedServices as $service): ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="service-card position-relative" style="opacity: 1; transform: none;">
                                    <?php if (isLoggedIn() && !isAdmin()): ?>
                                        <button class="service-query-btn" 
                                                onclick="openRequestModal(<?php echo $service['id']; ?>, '<?php echo escape($service['name']); ?>')"
                                                title="Отправить запрос">
                                            <i class="fas fa-question"></i>
                                            <span class="tooltip-text">Отправить запрос</span>
                                        </button>
                                    <?php endif; ?>
                                    
                                    <h4><?php echo escape($service['name']); ?></h4>
                                    <p class="text-muted"><?php echo escape($service['description']); ?></p>
                                    <?php if ($service['price']): ?>
                                        <p class="fw-bold text-success fs-5">Цена: <?php echo number_format($service['price'], 0, ',', ' '); ?> ₽</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        
        <!-- Показываем оставшиеся услуги, которые не попали в подкатегории -->
        <?php 
        $usedServiceIds = [];
        foreach ($subcategories as $subcategory) {
            $related = array_filter($services, function($service) use ($subcategory) {
                return stripos($service['name'], $subcategory['SubCategoryName']) !== false || 
                       stripos($subcategory['SubCategoryName'], $service['name']) !== false ||
                       stripos($service['name'], explode(' ', $subcategory['SubCategoryName'])[0]) !== false;
            });
            foreach ($related as $s) {
                $usedServiceIds[] = $s['id'];
            }
        }
        $otherServices = array_filter($services, function($service) use ($usedServiceIds) {
            return !in_array($service['id'], $usedServiceIds);
        });
        
        if (!empty($otherServices)):
        ?>
            <div class="mb-5">
                <h3 class="mb-4" style="color: var(--primary-color); font-weight: 700; padding-bottom: 10px; border-bottom: 2px solid var(--primary-color);">
                    Другие услуги
                </h3>
                <div class="row">
                    <?php foreach ($otherServices as $service): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="service-card position-relative" style="opacity: 1; transform: none;">
                                <?php if (isLoggedIn() && !isAdmin()): ?>
                                    <button class="service-query-btn" 
                                            onclick="openRequestModal(<?php echo $service['id']; ?>, '<?php echo escape($service['name']); ?>')"
                                            title="Отправить запрос">
                                        <i class="fas fa-question"></i>
                                        <span class="tooltip-text">Отправить запрос</span>
                                    </button>
                                <?php endif; ?>
                                
                                <h4><?php echo escape($service['name']); ?></h4>
                                <p class="text-muted"><?php echo escape($service['description']); ?></p>
                                <?php if ($service['price']): ?>
                                    <p class="fw-bold text-success fs-5">Цена: <?php echo number_format($service['price'], 0, ',', ' '); ?> ₽</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
    <?php else: ?>
        <!-- Показываем все услуги без группировки (когда выбраны "Все категории" или категория без подкатегорий) -->
        <div class="row">
            <?php if (empty($services)): ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        <p>Услуги не найдены в выбранной категории.</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($services as $service): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="service-card position-relative" style="opacity: 1; transform: none;">
                            <?php if (isLoggedIn() && !isAdmin()): ?>
                                <button class="service-query-btn" 
                                        onclick="openRequestModal(<?php echo $service['id']; ?>, '<?php echo escape($service['name']); ?>')"
                                        title="Отправить запрос">
                                    <i class="fas fa-question"></i>
                                    <span class="tooltip-text">Отправить запрос</span>
                                </button>
                            <?php endif; ?>
                            
                            <h4><?php echo escape($service['name']); ?></h4>
                            <p class="text-muted"><?php echo escape($service['description']); ?></p>
                            <?php if ($service['price']): ?>
                                <p class="fw-bold text-success fs-5">Цена: <?php echo number_format($service['price'], 0, ',', ' '); ?> ₽</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Модальное окно для запроса -->
<?php if (isLoggedIn() && !isAdmin()): ?>
<div class="modal fade" id="requestModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="color: white;">Отправить запрос</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="requestForm">
                    <input type="hidden" id="serviceId" name="service_id">
                    <div class="mb-3">
                        <label class="form-label">Услуга:</label>
                        <input type="text" class="form-control" id="serviceName" readonly>
                    </div>
                    <div class="mb-3">
                        <label for="message" class="form-label">Ваше сообщение:</label>
                        <textarea class="form-control" id="message" name="message" rows="5" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Отправить запрос</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function openRequestModal(serviceId, serviceName) {
    document.getElementById('serviceId').value = serviceId;
    document.getElementById('serviceName').value = serviceName;
    const modal = new bootstrap.Modal(document.getElementById('requestModal'));
    modal.show();
}

document.getElementById('requestForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('service_id', document.getElementById('serviceId').value);
    
    fetch('api/submit_request.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Ваш запрос успешно отправлен!');
            bootstrap.Modal.getInstance(document.getElementById('requestModal')).hide();
            document.getElementById('requestForm').reset();
        } else {
            alert('Ошибка: ' + (data.message || 'Не удалось отправить запрос'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Произошла ошибка при отправке запроса');
    });
});
</script>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
