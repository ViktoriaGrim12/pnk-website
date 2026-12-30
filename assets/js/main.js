// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', function() {
    // Кнопка "Наверх"
    const scrollToTopBtn = document.getElementById('scrollToTop');
    
    if (scrollToTopBtn) {
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 300) {
                scrollToTopBtn.classList.add('show');
            } else {
                scrollToTopBtn.classList.remove('show');
            }
        });
        
        scrollToTopBtn.addEventListener('click', function() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }
    
    // Плавное появление элементов при прокрутке
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);
    
    // Применяем к карточкам услуг и информации
    document.querySelectorAll('.service-card, .info-card, .stat-card').forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
        observer.observe(card);
    });
});

// Функция для отправки формы через AJAX
function submitForm(formId, url, callback) {
    const form = document.getElementById(formId);
    if (!form) return;
    
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(form);
        const xhr = new XMLHttpRequest();
        
        xhr.open('POST', url, true);
        xhr.onload = function() {
            if (xhr.status === 200) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    if (callback) callback(response);
                } catch (e) {
                    console.error('Ошибка парсинга ответа:', e);
                    alert('Произошла ошибка при отправке формы');
                }
            } else {
                alert('Произошла ошибка при отправке формы');
            }
        };
        
        xhr.onerror = function() {
            alert('Произошла ошибка соединения');
        };
        
        xhr.send(formData);
    });
}

// Функция для загрузки сообщений чата
function loadChatMessages(userId) {
    if (!userId) return;
    
    const xhr = new XMLHttpRequest();
    xhr.open('GET', `api/chat_messages.php?user_id=${userId}`, true);
    xhr.onload = function() {
        if (xhr.status === 200) {
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.success) {
                    const chatMessages = document.querySelector('.chat-messages');
                    if (chatMessages) {
                        chatMessages.innerHTML = response.messages;
                        chatMessages.scrollTop = chatMessages.scrollHeight;
                    }
                }
            } catch (e) {
                console.error('Ошибка загрузки сообщений:', e);
            }
        }
    };
    xhr.onerror = function() {
        console.error('Ошибка соединения при загрузке сообщений');
    };
    xhr.send();
}

// Автоматическое обновление чата каждые 3 секунды
function startChatAutoRefresh(userId) {
    if (!userId) return;
    
    const interval = setInterval(function() {
        loadChatMessages(userId);
    }, 3000);
    
    // Останавливаем при размонтировании (если нужно)
    return interval;
}

// Плавная прокрутка для якорных ссылок
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
        const href = this.getAttribute('href');
        if (href !== '#' && href.length > 1) {
            const target = document.querySelector(href);
            if (target) {
                e.preventDefault();
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        }
    });
});
