/* 幻隐 IM 管理后台 · 轻量交互脚本（原生 JS，无第三方依赖）
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 *
 * 交互约定（视图侧通过 data-* 属性声明）：
 *  - data-confirm="提示文案"             : 提交按钮二次确认（可配 data-confirm-title / data-confirm-ok / data-danger）
 *  - form[data-modal-fields]            : 确认弹层内渲染表单字段 HTML，字段值回填到同名 data-clone 隐藏域
 *  - data-auto-submit                   : select 变更后自动提交所在表单
 *  - form[data-once]                    : 提交后禁用按钮，避免重复提交
 *  - data-check-all="#selector"         : 全选/反选表格内 name="ids[]" 复选框
 */
(function () {
    'use strict';

    var mask = null;
    var pendingSubmit = null;

    function build() {
        if (mask) {
            return mask;
        }

        mask = document.createElement('div');
        mask.className = 'modal-mask';
        mask.innerHTML = '' +
            '<div class="modal" role="dialog" aria-modal="true" aria-labelledby="hy-modal-title">' +
            '  <div class="m-head"><h3 class="m-title" id="hy-modal-title">请确认操作</h3></div>' +
            '  <div class="m-body"><div class="m-text"></div><div class="m-fields"></div></div>' +
            '  <div class="m-foot">' +
            '    <button type="button" class="btn" data-modal-cancel>取消</button>' +
            '    <button type="button" class="btn btn-primary" data-modal-ok>确认</button>' +
            '  </div>' +
            '</div>';

        document.body.appendChild(mask);

        mask.querySelector('[data-modal-cancel]').addEventListener('click', close);
        mask.addEventListener('click', function (e) {
            if (e.target === mask) {
                close();
            }
        });
        mask.querySelector('[data-modal-ok]').addEventListener('click', function () {
            if (typeof pendingSubmit === 'function') {
                pendingSubmit();
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && mask && mask.classList.contains('show')) {
                close();
            }
        });

        return mask;
    }

    function close() {
        if (mask) {
            mask.classList.remove('show');
        }
        pendingSubmit = null;
    }

    function text(el, value) {
        if (el) {
            el.textContent = value || '';
        }
    }

    function submitNative(form) {
        if (window.HTMLFormElement && HTMLFormElement.prototype.submit) {
            HTMLFormElement.prototype.submit.call(form);
        } else {
            form.submit();
        }
    }

    /** 带表单字段的确认弹层 */
    function openModal(form, trigger) {
        var m = build();
        text(m.querySelector('.m-title'), form.getAttribute('data-modal-title') || '请确认操作');
        text(m.querySelector('.m-text'), form.getAttribute('data-modal-text') || '');
        m.querySelector('.m-fields').innerHTML = form.getAttribute('data-modal-fields') || '';

        var ok = m.querySelector('[data-modal-ok]');
        ok.className = 'btn ' + (trigger.hasAttribute('data-danger') ? 'btn-danger' : 'btn-primary');
        ok.textContent = trigger.getAttribute('data-confirm-ok') || '确认';

        pendingSubmit = function () {
            var sources = m.querySelectorAll('.m-fields [name]');
            for (var i = 0; i < sources.length; i++) {
                var dest = form.querySelector('[data-clone="' + sources[i].getAttribute('name') + '"]');
                if (dest) {
                    dest.value = sources[i].value;
                }
            }
            m.classList.remove('show');
            submitNative(form);
        };

        m.classList.add('show');

        var first = m.querySelector('.m-fields input, .m-fields select, .m-fields textarea');
        if (first) {
            first.focus();
            if (first.select) {
                first.select();
            }
        }
    }

    /** 纯确认弹层 */
    function openConfirm(form, trigger) {
        var m = build();
        text(m.querySelector('.m-title'), trigger.getAttribute('data-confirm-title') || '请确认操作');
        text(m.querySelector('.m-text'), trigger.getAttribute('data-confirm'));
        m.querySelector('.m-fields').innerHTML = '';

        var ok = m.querySelector('[data-modal-ok]');
        ok.className = 'btn ' + (trigger.hasAttribute('data-danger') ? 'btn-danger' : 'btn-primary');
        ok.textContent = trigger.getAttribute('data-confirm-ok') || '确认';

        pendingSubmit = function () {
            m.classList.remove('show');
            submitNative(form);
        };

        m.classList.add('show');
        ok.focus();
    }

    document.addEventListener('click', function (e) {
        var trigger = e.target.closest ? e.target.closest('[data-confirm]') : null;

        if (!trigger) {
            return;
        }

        var form = trigger.closest('form');

        if (!form) {
            return;
        }

        e.preventDefault();

        if (form.hasAttribute('data-modal-fields')) {
            openModal(form, trigger);
            return;
        }

        openConfirm(form, trigger);
    });

    document.addEventListener('change', function (e) {
        var el = e.target;

        if (!el.matches) {
            return;
        }

        if (el.matches('[data-auto-submit]')) {
            var form = el.closest('form');

            if (form) {
                submitNative(form);
            }
            return;
        }

        if (el.matches('[data-check-all]')) {
            var scope = document.querySelector(el.getAttribute('data-check-all'));
            var boxes = scope ? scope.querySelectorAll('input[type="checkbox"][name="ids[]"]') : [];

            for (var i = 0; i < boxes.length; i++) {
                boxes[i].checked = el.checked;
            }
        }
    });

    document.addEventListener('submit', function (e) {
        var form = e.target;

        if (!form.matches || !form.matches('form[data-once]')) {
            return;
        }

        window.setTimeout(function () {
            var btn = form.querySelector('button[type="submit"]');

            if (btn) {
                btn.disabled = true;
                btn.classList.add('is-disabled');
            }
        }, 15);
    });
})();
