/**
 * Глобальная логика интерфейса: корзина, избранное, тосты, прелоадер, карта.
 * Все функции в замыкании, снаружи доступны loadCartPanel и (при необходимости) updateBadges, toast.
 */
(function() {
  'use strict';

  /** Базовый URL для запросов (из PHP в window.BASE_URL). */
  function baseUrl() {
    return (typeof window.BASE_URL !== 'undefined' ? window.BASE_URL : '') || '';
  }

  /** CSRF-токен из meta[name="csrf-token"]. */
  function getCsrf() {
    var m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.getAttribute('content') : '';
  }

  /** Форматирование числа как цена с пробелами тысяч и символом ₽. */
  function formatPrice(num) {
    return (num + '').replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' ₽';
  }

  /** Показать тост-уведомление (info/success/error). */
  function toast(message, type) {
    type = type || 'info';
    var container = document.getElementById('toast-container');
    if (!container) return;
    var el = document.createElement('div');
    el.className = 'toast toast-' + type;
    el.textContent = message;
    container.appendChild(el);
    setTimeout(function() { el.remove(); }, 3000);
  }

  /** Экранирование HTML для безопасной вставки в разметку. */
  function escapeHtml(s) {
    var div = document.createElement('div');
    div.textContent = s;
    return div.innerHTML;
  }

  /** Обновить бейджи корзины и избранного в шапке. */
  function updateBadges(cartCount, favCount) {
    var cartBadge = document.getElementById('cart-badge');
    var favBadge = document.getElementById('fav-badge');
    if (cartBadge) {
      cartBadge.textContent = cartCount > 99 ? '99+' : cartCount;
      if (cartCount === 0) cartBadge.remove();
    } else if (cartCount > 0) {
      var trigger = document.getElementById('cart-trigger');
      if (trigger) {
        var b = document.createElement('span');
        b.className = 'dock-badge';
        b.id = 'cart-badge';
        b.textContent = cartCount > 99 ? '99+' : cartCount;
        trigger.appendChild(b);
      }
    }
    if (favBadge) {
      favBadge.textContent = favCount > 99 ? '99+' : favCount;
      if (favCount === 0) favBadge.remove();
    } else if (favCount > 0) {
      var favTrigger = document.getElementById('fav-trigger');
      if (favTrigger) {
        var b = document.createElement('span');
        b.className = 'dock-badge';
        b.id = 'fav-badge';
        b.textContent = favCount > 99 ? '99+' : favCount;
        favTrigger.appendChild(b);
      }
    }
  }

  /** POST-запрос к cart-actions.php с CSRF и колбэком при успехе. */
  function postCart(action, payload, callback) {
    var form = new FormData();
    form.append('csrf_token', getCsrf());
    form.append('action', action);
    if (payload) {
      if (payload.product_id !== undefined) form.append('product_id', String(payload.product_id));
      if (payload.id !== undefined) form.append('id', String(payload.id));
      if (payload.qty !== undefined) form.append('qty', String(payload.qty));
      if (payload.cart_index !== undefined) form.append('cart_index', String(payload.cart_index));
    }
    var xhr = new XMLHttpRequest();
    xhr.open('POST', baseUrl() + 'cart-actions.php');
    xhr.onload = function() {
      try {
        var data = JSON.parse(xhr.responseText);
        if (data.ok && callback) callback(data);
        else if (!data.ok) toast(data.error || 'Ошибка', 'error');
      } catch (e) {
        toast('Ошибка запроса', 'error');
      }
    };
    xhr.send(form);
  }

  /** Загрузить содержимое панели корзины по AJAX и отрисовать список + итоги. */
  function loadCartPanel() {
    var body = document.getElementById('cart-panel-body');
    var content = document.getElementById('cart-content');
    var empty = document.getElementById('cart-empty');
    var skeleton = document.getElementById('cart-skeleton');
    var footer = document.getElementById('cart-panel-footer');
    if (!body) return;

    if (skeleton) skeleton.classList.add('visible');
    if (content) content.classList.remove('visible');
    if (empty) empty.classList.remove('visible');

    var xhr = new XMLHttpRequest();
    xhr.open('GET', baseUrl() + 'cart-json.php');
    xhr.onload = function() {
      if (skeleton) skeleton.classList.remove('visible');
      try {
        var data = JSON.parse(xhr.responseText);
        if (!data.items || data.items.length === 0) {
          if (empty) empty.classList.add('visible');
          if (footer) footer.style.display = 'none';
        } else {
          if (content) content.classList.add('visible');
          if (footer) footer.style.display = 'block';
          if (content) {
            content.innerHTML = data.items.map(function(item) {
              var details = [item.color, item.size, item.fabric].filter(Boolean).join(' · ');
              return '<div class="cart-item" data-cart-index="' + item.cart_index + '" data-id="' + item.id + '">' +
                '<img class="cart-item-img" src="' + escapeHtml(item.image_path || '') + '" alt="" onerror="this.style.display=\'none\'">' +
                '<div class="cart-item-info">' +
                  '<div class="cart-item-name">' + escapeHtml(item.name) + '</div>' +
                  '<div class="cart-item-meta">' + escapeHtml(details) + '</div>' +
                  '<div class="cart-item-price">' + formatPrice(item.unit_price) + ' × ' + item.qty + ' = ' + formatPrice(item.sum) + '</div>' +
                  '<div class="cart-item-qty">' +
                    '<button type="button" data-action="minus">−</button>' +
                    '<span>' + item.qty + '</span>' +
                    '<button type="button" data-action="plus">+</button>' +
                  '</div>' +
                  '<button type="button" class="cart-item-remove" data-action="remove">Удалить</button>' +
                '</div>' +
              '</div>';
            }).join('');
          }
          var subtotalEl = document.getElementById('cart-subtotal');
          var vatEl = document.getElementById('cart-vat');
          var totalEl = document.getElementById('cart-total');
          if (subtotalEl) subtotalEl.textContent = formatPrice(data.subtotal);
          if (vatEl) vatEl.textContent = formatPrice(data.vat);
          if (totalEl) totalEl.textContent = formatPrice(data.total);
        }
        bindCartPanelEvents();
      } catch (e) {
        if (empty) empty.classList.add('visible');
        if (footer) footer.style.display = 'none';
      }
    };
    xhr.send();
  }

  /** Загрузить панель избранного по AJAX. */
  function loadFavoritesPanel() {
    var body = document.getElementById('favorites-panel-body');
    var content = document.getElementById('favorites-content');
    var empty = document.getElementById('favorites-empty');
    var skeleton = document.getElementById('favorites-skeleton');
    if (!body) return;

    if (skeleton) skeleton.classList.add('visible');
    if (content) content.classList.remove('visible');
    if (empty) empty.classList.remove('visible');

    var xhr = new XMLHttpRequest();
    xhr.open('GET', baseUrl() + 'favorites-json.php');
    xhr.onload = function() {
      if (skeleton) skeleton.classList.remove('visible');
      try {
        var data = JSON.parse(xhr.responseText);
        if (!data.items || data.items.length === 0) {
          if (empty) empty.classList.add('visible');
        } else {
          if (content) content.classList.add('visible');
          content.innerHTML = data.items.map(function(item) {
            return '<div class="fav-item" data-id="' + item.id + '">' +
              '<img class="fav-item-img" src="' + escapeHtml(item.image_path || '') + '" alt="" onerror="this.style.display=\'none\'">' +
              '<div class="fav-item-info">' +
                '<a href="' + baseUrl() + 'product.php?id=' + item.id + '" class="fav-item-name">' + escapeHtml(item.name) + '</a>' +
                '<div class="fav-item-price">от ' + formatPrice(item.price) + '</div>' +
                '<div class="fav-item-actions">' +
                  '<a href="' + baseUrl() + 'product.php?id=' + item.id + '" class="btn btn-small">Выбрать параметры</a>' +
                '</div>' +
              '</div>' +
            '</div>';
          }).join('');
        }
      } catch (e) {
        if (empty) empty.classList.add('visible');
      }
    };
    xhr.send();
  }

  /** Привязка кликов по кнопкам +/- и «Удалить» в панели корзины. */
  function bindCartPanelEvents() {
    var content = document.getElementById('cart-content');
    if (!content) return;
    content.querySelectorAll('.cart-item-qty button').forEach(function(btn) {
      btn.onclick = function() {
        var item = this.closest('.cart-item');
        var idx = parseInt(item.dataset.cartIndex, 10);
        var span = item.querySelector('.cart-item-qty span');
        var qty = parseInt(span.textContent, 10);
        if (this.dataset.action === 'plus') qty++; else qty = Math.max(0, qty - 1);
        postCart('update_cart', { cart_index: idx, qty: qty }, function(data) {
          updateBadges(data.cart_count, data.favorites_count);
          loadCartPanel();
        });
      };
    });
    content.querySelectorAll('.cart-item-remove').forEach(function(btn) {
      btn.onclick = function() {
        if (!confirm('Удалить из корзины?')) return;
        var item = this.closest('.cart-item');
        var idx = parseInt(item.dataset.cartIndex, 10);
        postCart('remove_cart', { cart_index: idx }, function(data) {
          updateBadges(data.cart_count, data.favorites_count);
          loadCartPanel();
          toast('Удалено');
        });
      };
    });
  }

  function openCartPanel() {
    var panel = document.getElementById('cart-panel');
    if (panel) {
      panel.classList.add('open');
      panel.setAttribute('aria-hidden', 'false');
      loadCartPanel();
    }
  }

  function closeCartPanel() {
    var panel = document.getElementById('cart-panel');
    if (panel) {
      panel.classList.remove('open');
      panel.setAttribute('aria-hidden', 'true');
    }
  }

  function openFavoritesPanel() {
    var panel = document.getElementById('favorites-panel');
    if (panel) {
      panel.classList.add('open');
      panel.setAttribute('aria-hidden', 'false');
      loadFavoritesPanel();
    }
  }

  function closeFavoritesPanel() {
    var panel = document.getElementById('favorites-panel');
    if (panel) {
      panel.classList.remove('open');
      panel.setAttribute('aria-hidden', 'true');
    }
  }

  // Открытие/закрытие панелей по клику
  document.getElementById('cart-trigger') && document.getElementById('cart-trigger').addEventListener('click', function(e) {
    e.preventDefault();
    openCartPanel();
  });
  document.getElementById('fav-trigger') && document.getElementById('fav-trigger').addEventListener('click', function(e) {
    e.preventDefault();
    openFavoritesPanel();
  });
  document.getElementById('cart-panel-close') && document.getElementById('cart-panel-close').addEventListener('click', closeCartPanel);
  document.getElementById('cart-panel-backdrop') && document.getElementById('cart-panel-backdrop').addEventListener('click', closeCartPanel);
  document.getElementById('favorites-panel-close') && document.getElementById('favorites-panel-close').addEventListener('click', closeFavoritesPanel);
  document.getElementById('favorites-panel-backdrop') && document.getElementById('favorites-panel-backdrop').addEventListener('click', closeFavoritesPanel);

  // Кнопки «В избранное» на карточках каталога (не на странице товара)
  document.querySelectorAll('.btn-fav').forEach(function(btn) {
    if (btn.closest('.product-detail')) return;
    btn.addEventListener('click', function(e) {
      e.preventDefault();
      var id = parseInt(this.dataset.id, 10);
      postCart('toggle_favorite', { product_id: id }, function(data) {
        updateBadges(data.cart_count, data.favorites_count);
        this.classList.toggle('active', data.in_favorites);
        var svg = this.querySelector('svg');
        if (svg) svg.setAttribute('fill', data.in_favorites ? 'currentColor' : 'none');
        toast(data.in_favorites ? 'В избранном' : 'Удалено из избранного');
      }.bind(this));
    });
  });

  window.loadCartPanel = loadCartPanel;

  // Инициализация Яндекс.Карты при наличии контейнера и API
  window.addEventListener('load', function() {
    var mapEl = document.getElementById('map-atelier');
    if (mapEl && window.ymaps && typeof ymaps.ready === 'function') {
      ymaps.ready(function() {
        var center = [54.734768, 55.957838];
        var map = new ymaps.Map('map-atelier', {
          center: center,
          zoom: 17,
          controls: ['zoomControl', 'fullscreenControl']
        });
        var placemark = new ymaps.Placemark(center, {
          balloonContent: '<strong>Ателье</strong><br>г. Уфа, ул. Российская, д. 100/3'
        }, {
          preset: 'islands#redDotIcon'
        });
        map.geoObjects.add(placemark);
      });
    }
  });

  // Подсветка шапки при скролле
  window.addEventListener('scroll', function() {
    var bar = document.getElementById('dock-bar');
    if (bar) bar.classList.toggle('scrolled', window.scrollY > 20);
  });

  // Скрытие прелоадера после загрузки страницы
  var preloader = document.querySelector('.preloader');
  if (preloader) {
    function hidePreloader() {
      preloader.classList.add('hidden');
    }
    if (document.readyState === 'complete') {
      setTimeout(hidePreloader, 150);
    } else {
      window.addEventListener('load', function() { setTimeout(hidePreloader, 400); });
      document.addEventListener('DOMContentLoaded', function() { setTimeout(hidePreloader, 800); });
    }
    setTimeout(hidePreloader, 5000);
  }
})();
