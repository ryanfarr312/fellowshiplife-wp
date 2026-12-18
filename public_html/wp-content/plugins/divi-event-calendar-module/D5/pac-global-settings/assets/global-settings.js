/**
 * PAC Global Settings: Media Library picker for the admin menu icon.
 */
jQuery(function ($) {
    'use strict';

    var $cell = $('.pac-global-settings-icon');
    var $input = $cell.find('input[type="hidden"]');
    var $preview = $cell.find('img');
    var frame;

    function showPreview(url) {
        $preview.attr('src', url || '').toggle(!!url);
    }

    $cell.on('click', '.pac-global-settings-icon-choose', function (event) {
        event.preventDefault();
        if (!frame) {
            frame = wp.media({
                title: pacGlobalSettings.chooseTitle,
                button: { text: pacGlobalSettings.chooseButton },
                library: { type: 'image' },
                multiple: false
            });
            frame.on('select', function () {
                var image = frame.state().get('selection').first().toJSON();
                var url = image.sizes && image.sizes.thumbnail ? image.sizes.thumbnail.url : image.url;
                $input.val(image.id);
                showPreview(url);
            });
        }
        frame.open();
    });

    // Saving: show the spinner like the PAC plugin dashboards' Save button.
    $('.pac-gs-body').on('submit', function () {
        // WordPress returns to the address the page was opened with; if that was the Export / Import
        // tab, drop it so a save always comes back to Global Settings.
        var $referer = $(this).find('input[name="_wp_http_referer"]');
        $referer.val(String($referer.val()).replace(/([?&])tab=[^&]*&?/, '$1').replace(/[?&]$/, ''));
        $(this).find('.pac-gs-save').addClass('is-saving').attr('aria-busy', 'true');
    });
    // Coming back with the browser's Back button must not leave the spinner on.
    $(window).on('pageshow', function () {
        $('.pac-gs-save').removeClass('is-saving').removeAttr('aria-busy');
    });

    // Escape hides the badge tooltip until the pointer or focus leaves it.
    var $tip = $('.pac-gs-badge-wrap');
    $tip.on('keydown', function (event) {
        if ('Escape' === event.key) {
            $tip.addClass('is-dismissed');
        }
    });
    $tip.on('mouseleave focusout', function () {
        $tip.removeClass('is-dismissed');
    });

    $cell.on('click', '.pac-global-settings-icon-reset', function (event) {
        event.preventDefault();
        $input.val('');
        showPreview($cell.data('default'));
    });
});

/**
 * PAC Global Settings: Export / Import of every Pee-Aye Creative plugin's settings.
 */
jQuery(function ($) {
    'use strict';

    // ── Tabs: switch without reloading, keep the address in step so a reload stays on the tab ──

    var $tabs = $('.pac-gs-tab');

    function showTab($tab) {
        $tabs.removeClass('is-active').attr({ 'aria-selected': 'false', tabindex: '-1' });
        $tab.addClass('is-active').attr({ 'aria-selected': 'true', tabindex: '0' });
        $('.pac-gs-panel').prop('hidden', true);
        $('#' + $tab.attr('aria-controls')).prop('hidden', false);
        if (window.history && window.history.replaceState) {
            window.history.replaceState(null, '', $tab.attr('href'));
        }
    }

    $tabs.on('click', function (event) {
        event.preventDefault();
        showTab($(this));
    });

    $tabs.on('keydown', function (event) {
        var index = $tabs.index(this);
        if (-1 !== ['ArrowRight', 'ArrowLeft', 'ArrowDown', 'ArrowUp'].indexOf(event.key)) {
            event.preventDefault();
            var step = 'ArrowRight' === event.key || 'ArrowDown' === event.key ? 1 : -1;
            var $next = $tabs.eq((index + step + $tabs.length) % $tabs.length);
            showTab($next);
            $next.trigger('focus');
        }
    });

    var $transfer = $('.pac-gs-transfer');
    if (!$transfer.length) {
        return;
    }
    var i18n = pacGlobalSettings.i18n;

    function post(action, data) {
        return $.post(pacGlobalSettings.ajaxUrl, $.extend({ action: action, nonce: pacGlobalSettings.nonce }, data));
    }

    function errorText(response) {
        var json = response && response.responseJSON ? response.responseJSON : response;
        return json && json.data && json.data.message ? json.data.message : i18n.failed;
    }

    function format(text) {
        var args = Array.prototype.slice.call(arguments, 1);
        return text.replace(/%(\d)\$s/g, function (match, n) {
            return args[n - 1];
        });
    }

    function busy($button, on) {
        $button.prop('disabled', on).attr('aria-busy', on ? 'true' : null);
    }

    // ── Export ────────────────────────────────────────────────────────────────

    var $exportStatus = $('.pac-gs-export-status');
    var $exportText = $('.pac-gs-export-text');

    function runExport($button, done) {
        var parts = $('.pac-gs-export-parts input:checked').map(function () {
            return this.value;
        }).get();
        busy($button, true);
        $exportStatus.text(i18n.working);
        $exportText.prop('hidden', true);
        post('pac_gs_transfer_export', { parts: parts, file_password: $('#pac-gs-export-password').val() })
            .done(function (response) {
                if (!response.success) {
                    $exportStatus.text(errorText(response));
                    return;
                }
                done(response.data);
                if (response.data.warnings && response.data.warnings.length) {
                    $exportStatus.text($exportStatus.text() + ' ' + response.data.warnings.join(' '));
                }
            })
            .fail(function (response) {
                $exportStatus.text(errorText(response));
            })
            .always(function () {
                busy($button, false);
            });
    }

    $('.pac-gs-export-download').on('click', function () {
        runExport($(this), function (data) {
            var url = URL.createObjectURL(new Blob([data.text], { type: 'application/json' }));
            var link = document.createElement('a');
            link.href = url;
            // The typed name, without characters a file name cannot hold; the site + date name when empty.
            var name = $.trim($('#pac-gs-export-name').val()).replace(/[\\/:*?"<>|]+/g, '').replace(/\.json$/i, '');
            link.download = name ? name + '.json' : data.filename;
            document.body.appendChild(link);
            link.click();
            link.remove();
            URL.revokeObjectURL(url);
            $exportStatus.text(i18n.downloaded);
        });
    });

    function showCopyBox(text) {
        $exportText.val(text).prop('hidden', false).trigger('focus').trigger('select');
        $exportStatus.text(i18n.copyManual);
    }

    $('.pac-gs-export-copy').on('click', function () {
        runExport($(this), function (data) {
            // The clipboard only works on https or localhost; otherwise show the text to copy by hand.
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(data.text).then(function () {
                    $exportStatus.text(i18n.copied);
                }, function () {
                    showCopyBox(data.text);
                });
            } else {
                showCopyBox(data.text);
            }
        });
    });

    // ── Import ────────────────────────────────────────────────────────────────

    var $importText = $('.pac-gs-import-text');
    var $importStatus = $('.pac-gs-import-status');
    var $preview = $('.pac-gs-import-preview');
    var $rows = $('.pac-gs-import-rows');
    var $results = $('.pac-gs-import-results');
    var checkedText = '';

    function resetPreview() {
        $preview.prop('hidden', true);
        $results.prop('hidden', true).empty();
        checkedText = '';
    }

    // A chosen file is read into the paste box, so both ways share one path.
    $('.pac-gs-import-file').on('change', function () {
        var file = this.files && this.files[0];
        resetPreview();
        if (!file) {
            return;
        }
        var reader = new FileReader();
        reader.onload = function () {
            $importText.val(reader.result);
            $importStatus.text('');
            $('.pac-gs-import-check').trigger('click');
        };
        reader.onerror = function () {
            $importStatus.text(i18n.readFailed);
        };
        reader.readAsText(file);
    });

    $importText.on('input', resetPreview);

    // Like Divi Assistant's import: the file and paste boxes only show after "I Understand" is ticked.
    $('#pac-gs-import-understand').on('change', function () {
        $('.pac-gs-import-steps').prop('hidden', !this.checked);
        if (!this.checked) {
            resetPreview();
            $importStatus.text('');
        }
    });

    $('.pac-gs-import-check').on('click', function () {
        var $button = $(this);
        var text = $importText.val();
        resetPreview();
        busy($button, true);
        $importStatus.text(i18n.working);
        post('pac_gs_transfer_preview', { settings: text })
            .done(function (response) {
                if (!response.success) {
                    $importStatus.text(errorText(response));
                    return;
                }
                $importStatus.text('');
                renderPreview(response.data);
                checkedText = text;
            })
            .fail(function (response) {
                $importStatus.text(errorText(response));
            })
            .always(function () {
                busy($button, false);
            });
    });

    function renderPreview(data) {
        var labels = { ready: i18n.ready, not_installed: i18n.notInstalled, nothing: i18n.nothing, not_in_file: i18n.notInFile };
        var ready = 0;
        $rows.empty();
        $.each(data.rows, function (index, row) {
            var $item = $('<li class="pac-gs-import-row"></li>').addClass('is-' + row.status.replace(/_/g, '-'));
            var $label = $('<label class="pac-gs-role"></label>');
            var $box = $('<input type="checkbox">').val(row.id);
            var status = labels[row.status] || '';
            if ('ready' === row.status) {
                ready++;
                $box.prop('checked', true);
                if (row.file_version && row.site_version && row.file_version !== row.site_version) {
                    status += ' (' + format(i18n.versions, row.file_version, row.site_version) + ')';
                }
            } else {
                $box.prop('disabled', true);
            }
            $label.append($box, $('<span class="pac-gs-import-name"></span>').text(row.label));
            $item.append($label, $('<span class="pac-gs-import-state"></span>').text(status));
            $rows.append($item);
        });
        $('.pac-gs-import-source').text(data.source && data.created ? format(i18n.fileFrom, data.source, data.created) : '');
        $('.pac-gs-import-locked').prop('hidden', !data.locked);
        $('#pac-gs-import-password').val('');
        $('.pac-gs-import-actions').prop('hidden', !ready);
        if (!ready) {
            $('.pac-gs-import-source').text(i18n.noneReady);
        }
        $preview.prop('hidden', false);
    }

    $('.pac-gs-import-run').on('click', function () {
        var $button = $(this);
        var parts = $rows.find('input:checked').map(function () {
            return this.value;
        }).get();
        if (!parts.length || !checkedText || !$('#pac-gs-import-understand').prop('checked')) {
            return;
        }
        $button.addClass('is-saving').attr('aria-busy', 'true');
        $results.prop('hidden', true).empty();
        post('pac_gs_transfer_import', { settings: checkedText, parts: parts, file_password: $('#pac-gs-import-password').val() })
            .done(function (response) {
                if (!response.success) {
                    $importStatus.text(errorText(response));
                    return;
                }
                $preview.prop('hidden', true);
                $.each(response.data.results, function (index, result) {
                    var $item = $('<li class="pac-gs-import-result"></li>').addClass(result.ok ? 'is-ok' : 'is-failed');
                    $item.append(
                        $('<span class="pac-gs-import-mark" aria-hidden="true"></span>').text(result.ok ? '✓' : '✗'),
                        $('<strong></strong>').text(result.label ? result.label + ': ' : ''),
                        $('<span></span>').text(result.message)
                    );
                    if (result.notes && result.notes.length) {
                        var $notes = $('<ul class="pac-gs-import-notes"></ul>');
                        $.each(result.notes, function (i, note) {
                            $notes.append($('<li></li>').text(note));
                        });
                        $item.append($notes);
                    }
                    $results.append($item);
                });
                $results.prop('hidden', false);
            })
            .fail(function (response) {
                $importStatus.text(errorText(response));
            })
            .always(function () {
                $button.removeClass('is-saving').removeAttr('aria-busy');
            });
    });
});
