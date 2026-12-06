/*
 * Project scripts on top of the template (main.js). Loaded after jQuery and
 * the template plugins.
 */
(function ($) {
  'use strict';

  $(function () {
    /* Home banner slider: the view adds .owl-carousel only when there is
       more than one slide, so a single banner stays a plain section. */
    $('.home-banner-slider.owl-carousel').owlCarousel({
      items: 1,
      loop: true,
      autoplay: true,
      autoplayTimeout: 6000,
      autoplayHoverPause: true,
      dots: true,
      nav: false,
    });

    initShowtimeModal($('#showtime-modal'));
    initSeatPlan($('[data-booking]'));
    initCheckout($('[data-checkout]'));
  });

  /*
   * Seat page: pick up to data-max-seats seats, show their codes and the total.
   * Each seat carries data-seat-id, data-seat-code and data-seat-price.
   */
  function initSeatPlan($plan) {
    if (!$plan.length) {
      return;
    }

    var max = parseInt($plan.data('max-seats'), 10) || 8;
    var $seats = $plan.find('[data-booking-seats]');
    var $total = $plan.find('[data-booking-total]');
    var $proceed = $plan.find('[data-booking-proceed]');

    function money(amount) {
      return amount.toLocaleString('vi-VN') + 'đ';
    }

    function refresh() {
      var $picked = $plan.find('.seat-available.selected');
      var codes = $picked.map(function () { return $(this).data('seat-code'); }).get();
      var total = 0;

      $picked.each(function () { total += parseInt($(this).data('seat-price'), 10); });

      $seats.text(codes.length ? codes.join(', ') : '—');
      $total.text(money(total));
      $proceed.toggleClass('disabled', !codes.length).attr('aria-disabled', codes.length ? 'false' : 'true');
    }

    function toggle($seat) {
      var selecting = !$seat.hasClass('selected');

      if (selecting && $plan.find('.seat-available.selected').length >= max) {
        window.alert('Bạn chỉ được chọn tối đa ' + max + ' ghế.');

        return;
      }

      $seat.toggleClass('selected', selecting).attr('aria-pressed', selecting ? 'true' : 'false');
      $seat.find('img').attr('src', $plan.data(selecting ? 'seat-selected' : 'seat-free'));
      refresh();
    }

    $plan.on('click', '.seat-available', function () {
      toggle($(this));
    });

    $plan.on('keydown', '.seat-available', function (event) {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        toggle($(this));
      }
    });

    /* Send the chosen seats with the form: one hidden seat_ids[] per seat. */
    $plan.find('[data-booking-form]').on('submit', function (event) {
      var $form = $(this);
      var $picked = $plan.find('.seat-available.selected');

      if (!$picked.length) {
        event.preventDefault();

        return;
      }

      $form.find('input[name="seat_ids[]"]').remove();
      $picked.each(function () {
        $('<input type="hidden" name="seat_ids[]">').val($(this).data('seat-id')).appendTo($form);
      });
      $proceed.addClass('disabled').attr('aria-disabled', 'true');
    });
  }

  /*
   * Checkout page: count down the seat hold (data-seconds-left), and add the
   * chosen snacks to the totals. When time is up, reload: the server frees the
   * seats and sends the customer back to the seat plan.
   */
  function initCheckout($checkout) {
    if (!$checkout.length) {
      return;
    }

    var secondsLeft = parseInt($checkout.data('seconds-left'), 10);
    var seatTotal = parseInt($checkout.data('seat-total'), 10) || 0;
    var $minutes = $checkout.find('[data-countdown-minutes]');
    var $seconds = $checkout.find('[data-countdown-seconds]');

    function money(amount) {
      return amount.toLocaleString('vi-VN') + 'đ';
    }

    function pad(value) {
      return (value < 10 ? '0' : '') + value;
    }

    function tick() {
      $minutes.text(pad(Math.floor(Math.max(secondsLeft, 0) / 60)));
      $seconds.text(pad(Math.max(secondsLeft, 0) % 60));

      if (secondsLeft <= 0) {
        clearInterval(timer);
        $checkout.find('[data-checkout-pay]').prop('disabled', true);
        window.location.reload();
      }

      secondsLeft -= 1;
    }

    function refreshTotals() {
      var productTotal = 0;

      $checkout.find('[data-product-quantity]').each(function () {
        productTotal += (parseInt(this.value, 10) || 0) * parseInt($(this).data('price'), 10);
      });

      $checkout.find('[data-product-total]').text(money(productTotal));
      $checkout.find('[data-grand-total]').text(money(seatTotal + productTotal));
    }

    $checkout.on('click', '[data-quantity-step]', function () {
      var $input = $(this).closest('.qty-control').find('[data-product-quantity]');
      var max = parseInt($input.attr('max'), 10) || 10;
      var value = (parseInt($input.val(), 10) || 0) + parseInt($(this).data('quantity-step'), 10);

      $input.val(Math.min(Math.max(value, 0), max));
      refreshTotals();
    });

    $checkout.on('input change', '[data-product-quantity]', refreshTotals);

    var timer = null;
    if (!isNaN(secondsLeft)) {
      tick();
      timer = setInterval(tick, 1000);
    }

    pollPayment($checkout.find('[data-payment-status]'));
  }

  /*
   * Payment page: every 3 seconds ask whether SePay confirmed the transfer;
   * reload once it is paid (shows the tickets) or the hold is over.
   */
  function pollPayment($status) {
    if (!$status.length) {
      return;
    }

    var url = $status.data('payment-status');

    function check() {
      $.getJSON(url).done(function (state) {
        if (state.paid || !state.pending) {
          window.location.reload();

          return;
        }

        setTimeout(check, 3000);
      }).fail(function () {
        setTimeout(check, 5000);
      });
    }

    setTimeout(check, 3000);
  }

  /*
   * "Mua vé" popup of a movie page: loads the showtimes on sale each time it
   * opens, then lets the customer narrow them by date, province and format.
   * Data: { dates: [{date, day, month, weekday}], showtimes: [{id, date, time,
   * format, province_id, province, cinema_id, cinema, address, room, url}] }.
   */
  function initShowtimeModal($modal) {
    if (!$modal.length) {
      return;
    }

    var state = { showtimes: [], date: null, province: null, format: null };
    var $dates = $modal.find('[data-showtime-dates]');
    var $provinces = $modal.find('[data-showtime-provinces]');
    var $formats = $modal.find('[data-showtime-formats]');
    var $cinemas = $modal.find('[data-showtime-cinemas]');

    function message(text) {
      $dates.add($provinces).add($formats).empty();
      $cinemas.empty().append($('<p class="showtime-message">').text(text));
    }

    /* Distinct values of `key` in the order they come (the server already sorted them). */
    function distinct(rows, key, labelKey) {
      var seen = {};

      return rows.reduce(function (list, row) {
        if (!seen[row[key]]) {
          seen[row[key]] = true;
          list.push({ value: String(row[key]), label: row[labelKey || key] });
        }

        return list;
      }, []);
    }

    function chips($box, options, current, kind) {
      $box.empty();
      options.forEach(function (option) {
        $('<button type="button" class="showtime-chip">')
          .toggleClass('active', option.value === current)
          .attr('data-kind', kind)
          .attr('data-value', option.value)
          .append(option.html || document.createTextNode(option.label))
          .appendTo($box);
      });
    }

    function pick(options, current) {
      return options.some(function (option) { return option.value === current; })
        ? current
        : (options[0] ? options[0].value : null);
    }

    function render(dates) {
      var ofDate = state.showtimes.filter(function (row) { return row.date === state.date; });
      var provinces = distinct(ofDate, 'province_id', 'province');
      state.province = pick(provinces, state.province);

      var ofProvince = ofDate.filter(function (row) { return String(row.province_id) === state.province; });
      var formats = distinct(ofProvince, 'format');
      state.format = pick(formats, state.format);

      chips($dates, dates.map(function (date) {
        return {
          value: date.date,
          html: $('<span class="showtime-date">')
            .append($('<span class="showtime-date-meta">').append($('<span>').text(date.month), $('<span>').text(date.weekday)))
            .append($('<span class="showtime-date-day">').text(date.day)),
        };
      }), state.date, 'date');
      chips($provinces, provinces, state.province, 'province');
      chips($formats, formats, state.format, 'format');

      $cinemas.empty();
      var rows = ofProvince.filter(function (row) { return row.format === state.format; });
      distinct(rows, 'cinema_id', 'cinema').forEach(function (cinema) {
        var ofCinema = rows.filter(function (row) { return String(row.cinema_id) === cinema.value; });
        var $times = $('<div class="showtime-times">');

        ofCinema.forEach(function (row) {
          $('<a class="showtime-slot">')
            .attr('href', row.url)
            .attr('data-showtime-id', row.id)
            .attr('title', row.room)
            .append($('<span class="showtime-slot-time">').text(row.time))
            .append($('<span class="showtime-slot-room">').text(row.room))
            .appendTo($times);
        });

        $('<div class="showtime-cinema">')
          .append($('<h5 class="showtime-cinema-name">').text(cinema.label))
          .append(ofCinema[0].address ? $('<p class="showtime-cinema-address">').text(ofCinema[0].address) : null)
          .append($times)
          .appendTo($cinemas);
      });
    }

    $modal.on('show.bs.modal', function () {
      message('Đang tải lịch chiếu...');

      $.getJSON($modal.data('url'))
        .done(function (data) {
          if (!data.dates.length) {
            message('Phim hiện chưa có suất chiếu.');

            return;
          }

          state.showtimes = data.showtimes;
          state.date = pick(data.dates.map(function (date) { return { value: date.date }; }), state.date);
          $modal.data('dates', data.dates);
          render(data.dates);
        })
        .fail(function () {
          message('Không tải được lịch chiếu, vui lòng thử lại.');
        });
    });

    $modal.on('click', '.showtime-chip', function () {
      state[$(this).data('kind')] = String($(this).data('value'));
      render($modal.data('dates'));
    });
  }
})(jQuery);
