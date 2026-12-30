<?php
require_once 'config/config.php';

$pageTitle = 'Контакты';

require_once 'includes/header.php';
?>

<div class="container my-5">
    <h1 class="text-center mb-5">Контакты</h1>
    
    <div class="row">
        <div class="col-md-7 mb-4" style="opacity: 1; transform: none;">
            <div class="map-container">
                <div id="map" style="width: 100%; height: 500px;"></div>
            </div>
        </div>
        <div class="col-md-5" style="opacity: 1; transform: none;">
            <div class="info-card">
                <h3 class="mb-4">Контактная информация</h3>
                <div class="mb-3">
                    <h5><i class="fas fa-map-marker-alt text-success me-2"></i>Адрес:</h5>
                    <p><?php echo escape(SITE_ADDRESS); ?></p>
                </div>
                <div class="mb-3">
                    <h5><i class="fas fa-envelope text-success me-2"></i>Email:</h5>
                    <p><a href="mailto:<?php echo SITE_EMAIL; ?>"><?php echo SITE_EMAIL; ?></a></p>
                </div>
                <div class="mb-3">
                    <h5><i class="fas fa-phone text-success me-2"></i>Телефоны:</h5>
                    <p>Отдел продаж: <a href="tel:<?php echo str_replace([' ', '(', ')', '-'], '', SITE_PHONE_SALES); ?>"><?php echo SITE_PHONE_SALES; ?></a></p>
                    <p>Техническая поддержка: <a href="tel:<?php echo str_replace([' ', '(', ')', '-'], '', SITE_PHONE_SUPPORT); ?>"><?php echo SITE_PHONE_SUPPORT; ?></a></p>
                </div>
                <div class="mb-3">
                    <h5><i class="fas fa-share-alt text-success me-2"></i>Социальные сети:</h5>
                    <p style="margin-bottom: -40px;">
                        <a href="<?php echo SITE_VK; ?>" target="_blank" class="social-link me-3">
                            <i class="fab fa-vk"></i> VK
                        </a>
                        <a href="<?php echo SITE_TELEGRAM; ?>" target="_blank" class="social-link">
                            <i class="fab fa-telegram"></i> Telegram
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://api-maps.yandex.ru/2.1/?apikey=YOUR_API_KEY&lang=ru_RU" type="text/javascript"></script>
<script>
ymaps.ready(function () {
    var myMap = new ymaps.Map('map', {
        center: [55.156063, 61.400739], 
        zoom: 17
    });
    
    var myPlacemark = new ymaps.Placemark([55.156063, 61.400739], {
        balloonContent: '<?php echo escape(SITE_ADDRESS); ?>'
    }, {
        preset: 'islands#greenDotIcon'
    });
    
    myMap.geoObjects.add(myPlacemark);
});
</script>

<?php require_once 'includes/footer.php'; ?>

