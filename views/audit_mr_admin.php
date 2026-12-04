<?php $this->view('partials/head'); ?>

<div class="container">
  <div class="row">
    <div class="col-lg-12">
        <h3><i class="fa fa-history"></i> <span data-i18n="audit_mr.audit_log"></span></h3>
        <p id="audit_mr-summary" class="text-muted" style="margin-bottom: 4px;"></p>
        <p class="text-muted" style="margin-bottom: 12px;"><span data-i18n="audit_mr.retention_note"></span></p>
        <div id="audit_mr-filters" style="margin-bottom: 12px;">
            <button id="show-failed-logins" type="button" class="btn btn-danger" data-toggle="tooltip" data-placement="top" data-i18n="[title]audit_mr.show_failed_logins_tooltip">
                <i class="fa fa-filter"></i> <span data-i18n="audit_mr.show_failed_logins">Show Failed Logins</span>
            </button>
            <button id="reset-filter" type="button" class="btn btn-default" style="display: none; margin-left: 8px;" data-toggle="tooltip" data-placement="top" data-i18n="[title]audit_mr.reset_filter_tooltip">
                <i class="fa fa-times"></i> <span data-i18n="audit_mr.reset_filter">Reset Filter</span>
            </button>
        </div>
        <table class="table table-striped table-condensed table-bordered" id="audit_mr-table">
            <thead>
              <tr>
                <th data-i18n="username"></th>
                <th data-i18n="audit_mr.timestamp;[title]audit_mr.timestamp_tooltip" data-toggle="tooltip" data-placement="top"></th>
                <th data-i18n="audit_mr.ip_address;[title]audit_mr.ip_address_tooltip" data-toggle="tooltip" data-placement="top"></th>
                <th data-i18n="audit_mr.action"></th>
                <th data-i18n="audit_mr.role"></th>
                <th data-i18n="audit_mr.user_agent"></th>
              </tr>
            </thead>
            <tbody>
                <tr>
                    <td data-i18n="listing.loading" colspan="6" class="dataTables_empty"></td>
                </tr>
            </tbody>
        </table>
    </div>
  </div>
</div>

<style>
#audit_mr-table td.audit-mr-ua {
    word-break: break-word;
    max-width: 280px;
}
</style>

<script>
    $(document).on('appReady', function() {
        var actionFilter = '';

        function auditMrEsc(value) {
            return String(value == null ? '' : value)
                .replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        }

        function auditMrText(data, type) {
            if (type !== 'display') {
                return data == null ? '' : data;
            }
            return auditMrEsc(data);
        }

        function auditMrLabel(css, text) {
            return '<span class="label ' + css + '">' + auditMrEsc(text) + '</span>';
        }

        function auditMrAction(data, type) {
            if (type !== 'display') {
                return data == null ? '' : data;
            }
            var labels = {
                'Login': ['label-success', 'audit_mr.login'],
                'Login Failed': ['label-danger', 'audit_mr.login_failed'],
                'Unauthorized': ['label-danger', 'audit_mr.unauthorized'],
                'Logout': ['label-info', 'audit_mr.logout']
            };
            if (!data) {
                return '';
            }
            if (labels[data]) {
                return auditMrLabel(labels[data][0], i18n.t(labels[data][1]));
            }
            return auditMrLabel('label-default', data);
        }

        function auditMrRole(data, type) {
            if (type !== 'display') {
                return data == null ? '' : data;
            }
            var labels = {
                'admin': ['label-info', 'audit_mr.admin'],
                'user': ['label-success', 'audit_mr.user'],
                'manager': ['label-warning', 'audit_mr.manager'],
                'archiver': ['label-warning', 'audit_mr.archiver'],
                'nobody': ['label-default', 'audit_mr.nobody']
            };
            if (!data) {
                return '';
            }
            if (labels[data]) {
                return auditMrLabel(labels[data][0], i18n.t(labels[data][1]));
            }
            return auditMrLabel('label-default', data);
        }

        function auditMrTime(data, type) {
            if (type !== 'display') {
                return data == null ? '' : data;
            }
            var secs = parseInt(data, 10);
            if (!secs) {
                return '';
            }
            var date = moment.unix(secs);
            if (!date.isValid()) {
                return '';
            }
            return '<span data-toggle="tooltip" data-placement="top" title="' + auditMrEsc(date.fromNow()) + '">'
                + auditMrEsc(date.format('llll'))
                + '</span>';
        }

        function auditMrTooltips($root) {
            $root.find('[data-toggle="tooltip"]').each(function() {
                var $el = $(this);
                if ($el.data('bs.tooltip')) {
                    $el.tooltip('destroy');
                }
                $el.tooltip({
                    placement: 'top',
                    container: 'body'
                });
            });
        }

        var dataTable = $('#audit_mr-table').DataTable({
            serverSide: true,
            processing: true,
            searchDelay: 350,
            order: [[1, 'desc']],
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            autoWidth: false,
            ajax: {
                url: appUrl + '/module/audit_mr/get_data_admin',
                data: function(d) {
                    d.action_filter = actionFilter;
                },
                dataSrc: function(json) {
                    if (json && json.summary) {
                        $('#audit_mr-summary').text(i18n.t('audit_mr.summary_24h', json.summary));
                    }
                    return (json && json.data) ? json.data : [];
                },
                error: function(xhr) {
                    if (xhr.status === 403) {
                        $('#audit_mr-summary').text(i18n.t('audit_mr.admins_only'));
                    }
                }
            },
            preDrawCallback: function() {
                $('#audit_mr-table [data-toggle="tooltip"]').each(function() {
                    var $el = $(this);
                    if ($el.data('bs.tooltip')) {
                        $el.tooltip('destroy');
                    }
                });
            },
            drawCallback: function() {
                auditMrTooltips($('#audit_mr-table'));
            },
            columns: [
                { data: 'username', render: auditMrText },
                { data: 'timestamp', render: auditMrTime },
                { data: 'ip_address', render: auditMrText },
                { data: 'action', render: auditMrAction },
                { data: 'role', render: auditMrRole },
                { data: 'user_agent', render: auditMrText }
            ],
            columnDefs: [
                { targets: 5, className: 'audit-mr-ua' }
            ]
        });

        auditMrTooltips($('#audit_mr-filters'));
        auditMrTooltips($('#audit_mr-table thead'));

        $('#show-failed-logins').on('click', function() {
            actionFilter = 'failed';
            dataTable.ajax.reload();
            $(this).hide();
            $('#reset-filter').show();
        });

        $('#reset-filter').on('click', function() {
            actionFilter = '';
            dataTable.ajax.reload();
            $(this).hide();
            $('#show-failed-logins').show();
        });
    });
</script>

<?php $this->view('partials/foot'); ?>
