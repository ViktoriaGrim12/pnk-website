<?php
require_once 'config/config.php';

$pageTitle = 'Главная';

$db = getDBConnection();

// Получаем топ 4 активных услуги
$stmt = $db->prepare("SELECT * FROM services WHERE is_active = 1 ORDER BY id ASC LIMIT 4");
$stmt->execute();
$topServices = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="hero-section">
    <div class="container">
        <div class="hero-content text-center">
            <h1 class="display-4 mb-4" style="color: white;">ООО «ПНК»</h1>
            <p class="lead mb-4">Компания, оказывающая широкий спектр услуг в сфере информационных технологий</p>
            <p class="mb-4">На рынке с 1999 года</p>
            <a href="services.php" class="btn btn-light btn-lg" style=" margin-top: 30px;">Наши услуги</a>
        </div>
    </div>
</div>

<div class="container my-5">
    <section class="about-section mb-5">
        <div class="row">
            <div class="col-md-12">
                <h2 class="text-center mb-4">О компании</h2>
                <div class="info-card" style="opacity: 1; transform: none; margin-bottom: -60px;">
                    <p>ООО «ПНК» — это компания, оказывающая широкий спектр услуг в сфере информационных технологий. На рынке с 1999 года.</p>
                    <p>ООО «ПНК» обладает лицензией ФСТЭК России на деятельность по технической защите конфиденциальной информации, лицензией ФСБ России на осуществление разработки, производства, распространения шифровальных (криптографических) средств.</p>
                    <p>Официальный партнёр разработчиков программного обеспечения, производителей средств защиты информации, оператора ЭДО, производителей кассового оборудования, производителей защищённых носителей информации.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="services-section mb-5">
        <h2 class="text-center mb-4" style="margin-top: 120px;">Популярные услуги</h2>
        <div class="row">
            <?php foreach ($topServices as $service): ?>
                <div class="col-md-6 col-lg-3 mb-4">
                    <div class="service-card" style="opacity: 1; transform: none;">
                        <h4><?php echo escape($service['name']); ?></h4>
                        <p class="text-muted"><?php echo escape(substr($service['description'], 0, 100)) . '...'; ?></p>
                        <p class="fw-bold text-success">Цена: <?php echo number_format($service['price'], 0, ',', ' '); ?> ₽</p>
                        <a href="services.php" class="btn btn-primary btn-sm">Подробнее</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<?php require_once 'includes/footer.php'; ?>

