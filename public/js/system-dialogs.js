(function () {
    if (window.systemDialogs || window.systemDialogsLoading) {
        return;
    }

    window.systemDialogsLoading = true;
    const script = document.currentScript;

    function initializeSystemDialogs() {
        const stylesheet = script && script.dataset.stylesheet;
        let stylesheetLoaded = Promise.resolve();

        if (stylesheet && !document.querySelector('[data-system-dialogs-styles]')) {
            const link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = stylesheet;
            link.dataset.systemDialogsStyles = '';
            stylesheetLoaded = new Promise(function (resolve) {
                link.addEventListener('load', resolve, { once: true });
                link.addEventListener('error', function () {
                    console.error('No se pudo cargar el estilo de los diálogos del sistema:', stylesheet);
                    resolve();
                }, { once: true });
            });
            document.head.appendChild(link);
        }

        const dialog = document.createElement('dialog');
        dialog.className = 'system-dialog';
        dialog.setAttribute('aria-labelledby', 'system-dialog-title');
        dialog.setAttribute('aria-describedby', 'system-dialog-message');

        const content = document.createElement('div');
        content.className = 'system-dialog__content';

        const heading = document.createElement('div');
        heading.className = 'system-dialog__heading';

        const icon = document.createElement('span');
        icon.className = 'system-dialog__icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = '!';

        const title = document.createElement('h2');
        title.className = 'system-dialog__title';
        title.id = 'system-dialog-title';

        const message = document.createElement('p');
        message.className = 'system-dialog__message';
        message.id = 'system-dialog-message';

        const actions = document.createElement('div');
        actions.className = 'system-dialog__actions';

        const cancelButton = document.createElement('button');
        cancelButton.type = 'button';
        cancelButton.className = 'system-dialog__button system-dialog__button--secondary';
        cancelButton.textContent = 'Cancelar';

        const confirmButton = document.createElement('button');
        confirmButton.type = 'button';
        confirmButton.className = 'system-dialog__button system-dialog__button--primary';

        heading.append(icon, title);
        content.append(heading, message, actions);
        dialog.append(content);
        document.body.append(dialog);

        const queue = [];
        let activeDialog = null;

        function showNextDialog() {
            if (activeDialog || queue.length === 0) {
                return;
            }

            activeDialog = queue.shift();
            const dialogToShow = activeDialog;

            stylesheetLoaded.then(function () {
                if (activeDialog !== dialogToShow) {
                    return;
                }

                const destructive = /elimin|borrar|delete/i.test(activeDialog.message);

                dialog.setAttribute(
                    'role',
                    activeDialog.kind === 'notice' ? 'alertdialog' : 'dialog'
                );
                title.textContent = activeDialog.kind === 'notice'
                    ? 'Aviso'
                    : destructive ? 'Confirmar eliminación' : 'Confirmar acción';
                message.textContent = activeDialog.message;
                icon.textContent = activeDialog.kind === 'notice' ? 'i' : destructive ? '!' : '?';
                confirmButton.textContent = activeDialog.kind === 'notice'
                    ? 'Entendido'
                    : destructive ? 'Eliminar' : 'Confirmar';
                confirmButton.className = 'system-dialog__button system-dialog__button--primary'
                    + (destructive && activeDialog.kind === 'confirm'
                        ? ' system-dialog__button--danger'
                        : '');
                actions.replaceChildren();

                if (activeDialog.kind === 'confirm') {
                    actions.append(cancelButton, confirmButton);
                } else {
                    actions.append(confirmButton);
                }

                dialog.showModal();
                confirmButton.focus();
            });
        }

        function enqueueDialog(kind, text) {
            return new Promise(function (resolve) {
                queue.push({
                    kind: kind,
                    message: String(text),
                    resolve: resolve,
                    opener: document.activeElement,
                });
                showNextDialog();
            });
        }

        function finishDialog(confirmed) {
            if (!activeDialog) {
                return;
            }

            const finished = activeDialog;
            activeDialog = null;
            dialog.close();
            finished.resolve(confirmed);
            showNextDialog();

            if (!activeDialog && finished.opener && finished.opener.isConnected) {
                finished.opener.focus();
            }
        }

        cancelButton.addEventListener('click', function () {
            finishDialog(false);
        });

        confirmButton.addEventListener('click', function () {
            finishDialog(true);
        });

        dialog.addEventListener('cancel', function (event) {
            event.preventDefault();
            finishDialog(activeDialog && activeDialog.kind === 'notice');
        });

        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                finishDialog(activeDialog && activeDialog.kind === 'notice');
            }
        });

        function resubmitForm(form, submitter) {
            if (typeof form.requestSubmit === 'function') {
                if (submitter) {
                    form.requestSubmit(submitter);
                } else {
                    form.requestSubmit();
                }
                return;
            }

            HTMLFormElement.prototype.submit.call(form);
        }

        document.querySelectorAll('form[data-system-confirm]').forEach(function (form) {
            const confirmationMessage = form.dataset.systemConfirm;

            form.addEventListener('submit', function (event) {
                if (form.dataset.systemConfirmationPassed === 'true') {
                    delete form.dataset.systemConfirmationPassed;
                    return;
                }

                event.preventDefault();
                event.stopImmediatePropagation();
                const submitter = event.submitter;

                enqueueDialog('confirm', confirmationMessage).then(function (confirmed) {
                    if (!confirmed) {
                        return;
                    }

                    form.dataset.systemConfirmationPassed = 'true';
                    resubmitForm(form, submitter);
                });
            }, true);
        });

        const confirmedClicks = new WeakSet();

        document.querySelectorAll('[data-system-confirm]:not(form)').forEach(function (element) {
            const confirmationMessage = element.dataset.systemConfirm;

            element.addEventListener('click', function (event) {
                if (confirmedClicks.has(element)) {
                    confirmedClicks.delete(element);
                    return;
                }

                event.preventDefault();
                event.stopImmediatePropagation();

                enqueueDialog('confirm', confirmationMessage).then(function (confirmed) {
                    if (!confirmed) {
                        return;
                    }

                    if (element.form && element.type === 'submit') {
                        resubmitForm(element.form, element);
                    } else if (element.href) {
                        window.location.assign(element.href);
                    } else {
                        confirmedClicks.add(element);
                        element.click();
                    }
                });
            }, true);
        });

        window.systemDialogs = {
            notice: function (text) {
                return enqueueDialog('notice', text);
            },
            confirm: function (text) {
                return enqueueDialog('confirm', text);
            },
        };
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeSystemDialogs, { once: true });
    } else {
        initializeSystemDialogs();
    }
})();
