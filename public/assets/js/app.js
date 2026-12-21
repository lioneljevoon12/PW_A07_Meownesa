$(function () {
    'use strict';

    $.ajaxSetup({
        headers: { 'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content') }
    });

    var $grid = $('#cat-grid');
    if ($grid.length) {
        var $form = $('#filter-form');
        var timer = null;
        var request = null;

        function updateCount() {
            var n = $grid.find('.mn-cat-card').length;
            $('#result-count').text(n ? n + ' kucing ditemukan' : '');
        }

        function load() {
            var query = $form.serialize();
            if (request) { request.abort(); }
            $grid.addClass('loading');
            request = $.get($grid.data('endpoint'), query)
                .done(function (html) {
                    $grid.html(html);
                    updateCount();
                    history.replaceState(null, '', window.location.pathname + (query ? '?' + query : ''));
                })
                .fail(function (xhr, status) {
                    if (status !== 'abort') {
                        $grid.html('<div class="col-12"><div class="alert alert-danger">Gagal memuat data. Coba lagi.</div></div>');
                    }
                })
                .always(function () { $grid.removeClass('loading'); });
        }

        $form.on('submit', function (e) { e.preventDefault(); load(); });
        $form.on('change', 'select', load);
        $form.on('input', 'input[type="search"]', function () {
            clearTimeout(timer);
            timer = setTimeout(load, 300);
        });
        $('#filter-reset').on('click', function () {
            setTimeout(load, 0);
        });
        updateCount();
    }

    $('.mn-thumb-btn').on('click', function () {
        $('#gallery-main').attr('src', $(this).data('src'));
        $('.mn-thumb-btn').removeClass('active');
        $(this).addClass('active');
    });

    $('#login-form').on('submit', function (e) {
        if (!this.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        $(this).addClass('was-validated');
    });
    $('#toggle-pass').on('click', function () {
        var $i = $('#password');
        var show = $i.attr('type') === 'password';
        $i.attr('type', show ? 'text' : 'password');
        $(this).find('i').toggleClass('bi-eye', !show).toggleClass('bi-eye-slash', show);
    });
});

$(function () {
    var $tabel = $('#tabel-kucing');
    if ($tabel.length) {
        var $form = $('#filter-admin');
        var timer = null;
        var muat = function (query) {
            $tabel.addClass('loading');
            $.get($tabel.data('endpoint'), query)
                .done(function (html) {
                    $tabel.html(html);
                    history.replaceState(null, '', window.location.pathname + (query ? '?' + query : ''));
                })
                .fail(function () { $tabel.html('<div class="alert alert-danger m-3">Gagal memuat data. Coba lagi.</div>'); })
                .always(function () { $tabel.removeClass('loading'); });
        };
        $form.on('submit', function (e) { e.preventDefault(); muat($form.serialize()); });
        $form.on('change', 'select', function () { muat($form.serialize()); });
        $form.on('input', 'input[type="search"]', function () {
            clearTimeout(timer);
            timer = setTimeout(function () { muat($form.serialize()); }, 300);
        });
        $tabel.on('click', '.js-halaman', function (e) {
            e.preventDefault();
            if (!$(this).hasClass('disabled')) { muat(this.search.slice(1)); }
        });
    }

    $(document).on('submit', '.js-konfirmasi', function (e) {
        if (!window.confirm($(this).data('pesan') || 'Lanjutkan?')) { e.preventDefault(); }
    });
});

$(function () {
    var $modal = $('#modal-berkas');
    if (!$modal.length) { return; }
    var modal = new bootstrap.Modal($modal[0]);
    var $img = $('#modal-berkas-img');
    var $muat = $('#modal-berkas-muat');

    $(document).on('click', '.js-lihat-berkas', function () {
        $('#modal-berkas-judul').text($(this).data('judul'));
        $img.addClass('d-none').attr('src', '');
        $muat.removeClass('d-none');
        modal.show();
        $img.one('load', function () { $muat.addClass('d-none'); $img.removeClass('d-none'); })
            .one('error', function () { $muat.addClass('d-none'); $img.after('<div class="alert alert-danger mb-0">Berkas tidak dapat dibuka.</div>'); })
            .attr('src', $(this).data('src'));
    });
    $modal.on('hidden.bs.modal', function () { $img.attr('src', ''); $modal.find('.alert').remove(); });
});
