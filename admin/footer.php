    </main>
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5><?php echo SITE_NAME; ?></h5>
                    <p>ООО «ПНК» — компания, оказывающая широкий спектр услуг в сфере информационных технологий. На рынке с 1999 года.</p>
                </div>
                <div class="col-md-4">
                    <h5>Контакты</h5>
                    <p><i class="fas fa-envelope"></i> <?php echo SITE_EMAIL; ?></p>
                    <p><i class="fas fa-phone"></i> Отдел продаж: <?php echo SITE_PHONE_SALES; ?></p>
                    <p><i class="fas fa-phone"></i> Техподдержка: <?php echo SITE_PHONE_SUPPORT; ?></p>
                </div>
                <div class="col-md-4">
                    <h5>Социальные сети</h5>
                    <a href="<?php echo SITE_VK; ?>" target="_blank" class="social-link"><i class="fab fa-vk"></i> VK</a><br>
                    <a href="<?php echo SITE_TELEGRAM; ?>" target="_blank" class="social-link"><i class="fab fa-telegram"></i> Telegram</a>
                </div>
            </div>
            <hr>
            <div class="text-center">
                <p>&copy; <?php echo date('Y'); ?> ООО «ПНК». Все права защищены.</p>
            </div>
        </div>
    </footer>
    
    <!-- Кнопка "Наверх" -->
    <button id="scrollToTop" class="scroll-to-top" title="Наверх">
        <i class="fas fa-arrow-up"></i>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <?php if (isset($extraScripts)): ?>
        <?php foreach ($extraScripts as $script): ?>
            <script src="<?php echo $script; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>

