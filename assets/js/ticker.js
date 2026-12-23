/**
 * assets/js/ticker.js  (FR-26: real-time rate ticker)
 * Redraws the rate cards every few seconds with fresh numbers from api/rates.php (AJAX).
 * The server already drew the first cards, so the page also works without JavaScript.
 * Needs app.js (it provides HarvestLink.getJSON). Plain JavaScript only.
 *
 * All wording comes from data-* attributes that PHP printed from includes/lang/en_rates.php.
 */
(function () {
    'use strict';

    var box = document.getElementById('rateTicker');
    var status = document.getElementById('tickerStatus');
    if (!box || !status || !window.HarvestLink) { return; }

    var url = box.getAttribute('data-url');
    var seconds = parseInt(box.getAttribute('data-interval'), 10) || 30;
    var text = {
        perKg: box.getAttribute('data-per-kg'),
        noRate: box.getAttribute('data-no-rate'),
        up: box.getAttribute('data-up'),
        down: box.getAttribute('data-down'),
        same: box.getAttribute('data-same'),
        updated: box.getAttribute('data-updated'),
        failed: box.getAttribute('data-failed'),
        signedOut: box.getAttribute('data-signed-out')
    };
    var timer = null;

    // Money for display only, like PHP's fmt_money(): Rs. 1,234.50
    function money(value) {
        return 'Rs. ' + Number(value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    // Small inline SVG arrow (same shapes as rate_arrow_svg() in includes/rates.php)
    function arrow(direction) {
        var ns = 'http://www.w3.org/2000/svg';
        var svg = document.createElementNS(ns, 'svg');
        svg.setAttribute('class', 'arrow');
        svg.setAttribute('viewBox', '0 0 12 12');
        svg.setAttribute('aria-hidden', 'true');
        var shape;
        if (direction === 'same') {
            shape = document.createElementNS(ns, 'rect');
            shape.setAttribute('x', '2'); shape.setAttribute('y', '5');
            shape.setAttribute('width', '8'); shape.setAttribute('height', '2'); shape.setAttribute('rx', '1');
        } else {
            shape = document.createElementNS(ns, 'path');
            shape.setAttribute('d', direction === 'up' ? 'M6 2l4.5 7h-9z' : 'M6 10L1.5 3h9z');
        }
        svg.appendChild(shape);
        return svg;
    }

    function element(tag, className, content) {
        var el = document.createElement(tag);
        if (className) { el.className = className; }
        if (content !== undefined) { el.textContent = content; }   // textContent, never innerHTML
        return el;
    }

    function card(rate) {
        var article = element('article', 'rate-card' + (rate.photo ? ' has-photo' : ''));
        if (rate.photo) {
            var photo = element('img', 'rate-photo');
            photo.src = rate.photo;
            photo.alt = '';                          // decoration: the crop name is written next to it
            article.appendChild(photo);
        }
        var body = element('div', 'rate-body');
        article.appendChild(body);
        body.appendChild(element('h3', 'rate-name', rate.name));
        if (rate.rate === null) {
            body.appendChild(element('p', 'rate-value none', text.noRate));
            return article;
        }
        var value = element('p', 'rate-value', money(rate.rate) + ' ');
        value.appendChild(element('small', '', text.perKg));
        body.appendChild(value);
        if (rate.direction !== 'none') {
            var line = element('p', 'rate-change ' + rate.direction);
            line.appendChild(arrow(rate.direction));
            var message = rate.direction === 'same' ? text.same : text[rate.direction].replace('%s', money(rate.change));
            line.appendChild(element('span', '', message));
            body.appendChild(line);
        }
        return article;
    }

    function draw(rates) {
        box.textContent = '';                       // clear the old cards
        rates.forEach(function (rate) { box.appendChild(card(rate)); });
    }

    function refresh() {
        if (document.hidden) { return; }            // nobody is looking: save the server's time
        window.HarvestLink.getJSON(url).then(function (data) {
            draw(data.rates);
            status.textContent = text.updated.replace('%s', data.as_of);
            status.classList.remove('is-error');
        }).catch(function (error) {
            status.classList.add('is-error');
            if (error.message === 'Not signed in') {   // session ended (idle timeout): stop asking
                status.textContent = text.signedOut;
                window.clearInterval(timer);
            } else {
                status.textContent = text.failed;    // keep the old cards on screen
            }
        });
    }

    timer = window.setInterval(refresh, seconds * 1000);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) { refresh(); }         // catch up as soon as the tab is visible again
    });
})();
