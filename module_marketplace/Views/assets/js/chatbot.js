/**
 * MedLink chatbot widget.
 *
 * Vanilla JS, event delegation on #chatbotMessages.
 * Persists messages in the database via PHP endpoints and supports:
 *   - Copy (all messages, plain text, "Copié !" feedback)
 *   - Edit (user messages: inline textarea, Enter save, Shift+Enter newline, Esc cancel,
 *     "modifié" label, truncates and regenerates subsequent bot response)
 *   - Delete (user messages: in-page modal confirmation, deletes message + paired bot reply)
 */
(function () {
    'use strict';

    if (window.__medlinkChatbotLoaded) {
        return;
    }
    window.__medlinkChatbotLoaded = true;

    var root = document.getElementById('chatbot');
    if (!root) {
        return;
    }

    var toggle = document.getElementById('chatbotToggle');
    var panel = document.getElementById('chatbotPanel');
    var close = document.getElementById('chatbotClose');
    var form = document.getElementById('chatbotForm');
    var input = document.getElementById('chatbotInput');
    var send = document.getElementById('chatbotSend');
    var messages = document.getElementById('chatbotMessages');
    var typing = document.getElementById('chatbotTyping');
    var confirmModal = document.getElementById('chatbotConfirmModal');
    var confirmCancel = document.getElementById('chatbotConfirmCancel');
    var confirmOk = document.getElementById('chatbotConfirmOk');
    var initialScript = document.getElementById('chatbotInitialMessages');

    if (!toggle || !panel || !close || !form || !input || !send || !messages || !typing) {
        return;
    }

    var endpoint = root.getAttribute('data-endpoint') || '';
    var scriptBasePath = window.location.pathname.replace(/[^/]*$/, '');
    var updateEndpoint = root.getAttribute('data-update-endpoint') || (scriptBasePath + 'index.php?page=update-message');
    var deleteEndpoint = root.getAttribute('data-delete-endpoint') || (scriptBasePath + 'index.php?page=delete-message');
    var csrf = root.getAttribute('data-csrf') || '';
    var maxLength = parseInt(root.getAttribute('data-max-length') || '1000', 10);
    if (!isFinite(maxLength) || maxLength < 1) {
        maxLength = 1000;
    }

    var maxSentHistory = 10;
    var history = [];
    var sending = false;
    var pendingDeleteId = 0;
    var greeting = 'Bonjour ! Je suis l\'assistant MedLink. Posez-moi une question sur la boutique, vos commandes ou vos factures.';

    var ICONS = {
        copy: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>',
        edit: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>',
        trash: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/></svg>'
    };

    function loadInitialMessages() {
        if (!initialScript) {
            return [];
        }
        try {
            var parsed = JSON.parse(initialScript.textContent || '[]');
            if (!Array.isArray(parsed)) {
                return [];
            }
            return parsed.filter(function (m) {
                return m && typeof m === 'object' && typeof m.contenu === 'string';
            });
        } catch (e) {
            return [];
        }
    }

    function scrollToBottom() {
        messages.scrollTop = messages.scrollHeight;
    }

    function buildActionBtn(action, label, iconHtml) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'chatbot-action-btn';
        btn.setAttribute('data-action', action);
        btn.setAttribute('aria-label', label);
        btn.title = label;
        btn.innerHTML = iconHtml;
        return btn;
    }

    function createMessageElement(msgObj, isError) {
        var role = msgObj.role === 'user' ? 'user' : 'bot';
        var idMessage = parseInt(msgObj.id_message || 0, 10);
        var text = String(msgObj.contenu || '');
        var isEdited = Boolean(msgObj.edited_at);

        var wrapper = document.createElement('div');
        wrapper.className = 'chatbot-message chatbot-message--' + (role === 'user' ? 'user' : 'assistant');
        if (isError) {
            wrapper.className += ' chatbot-message--error';
        }
        if (idMessage > 0) {
            wrapper.setAttribute('data-message-id', String(idMessage));
        }
        wrapper.setAttribute('data-role', role);

        var bubble = document.createElement('div');
        bubble.className = 'chatbot-message-bubble';
        bubble.textContent = text;
        wrapper.appendChild(bubble);

        if (isEdited) {
            var edited = document.createElement('span');
            edited.className = 'chatbot-edited-label';
            edited.textContent = 'modifié';
            wrapper.appendChild(edited);
        }

        if (!isError) {
            var toolbar = document.createElement('div');
            toolbar.className = 'chatbot-msg-actions';
            toolbar.setAttribute('role', 'toolbar');
            toolbar.setAttribute('aria-label', 'Actions du message');

            toolbar.appendChild(buildActionBtn('copy', 'Copier le message', ICONS.copy));

            if (role === 'user' && idMessage > 0) {
                toolbar.appendChild(buildActionBtn('edit', 'Modifier le message', ICONS.edit));
                toolbar.appendChild(buildActionBtn('delete', 'Supprimer le message', ICONS.trash));
            }

            wrapper.appendChild(toolbar);
        }

        return wrapper;
    }

    function appendMessageObj(msgObj, isError) {
        var el = createMessageElement(msgObj, isError);
        messages.appendChild(el);
        scrollToBottom();
        return el;
    }

    function removeGreetingIfPresent() {
        var greetingEl = messages.querySelector('[data-greeting="1"]');
        if (greetingEl) {
            greetingEl.remove();
        }
    }

    function renderHistory() {
        messages.textContent = '';

        if (history.length === 0) {
            var greet = createMessageElement({ id_message: 0, role: 'bot', contenu: greeting, edited_at: null }, false);
            greet.setAttribute('data-greeting', '1');
            messages.appendChild(greet);
            return;
        }

        for (var i = 0; i < history.length; i++) {
            messages.appendChild(createMessageElement(history[i], false));
        }
        scrollToBottom();
    }

    function setTyping(visible) {
        typing.hidden = !visible;
        if (visible) {
            scrollToBottom();
        }
    }

    function setSending(value) {
        sending = value;
        send.disabled = value;
        input.disabled = value;
    }

    function resizeInput() {
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 96) + 'px';
    }

    function openPanel() {
        panel.hidden = false;
        root.classList.add('is-open');
        toggle.setAttribute('aria-expanded', 'true');
        toggle.setAttribute('aria-label', 'Fermer l\'assistant IA MedLink');

        if (messages.childElementCount === 0) {
            renderHistory();
        }

        window.setTimeout(function () {
            input.focus({ preventScroll: true });
            scrollToBottom();
        }, 20);
    }

    function closePanel(restoreFocus) {
        closeConfirmModal();
        panel.hidden = true;
        root.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Ouvrir l\'assistant IA MedLink');

        if (restoreFocus) {
            toggle.focus({ preventScroll: true });
        }
    }

    function isOpen() {
        return !panel.hidden;
    }

    function postJson(url, payload) {
        var controller = null;
        var timer = null;

        if (typeof window.AbortController === 'function') {
            controller = new window.AbortController();
            timer = window.setTimeout(function () {
                controller.abort();
            }, 45000);
        }

        var options = {
            method: 'POST',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-Token': csrf
            },
            body: JSON.stringify(payload)
        };

        if (controller) {
            options.signal = controller.signal;
        }

        return fetch(url, options)
            .then(function (response) {
                return response.json().catch(function () {
                    return null;
                }).then(function (data) {
                    if (timer !== null) {
                        window.clearTimeout(timer);
                    }
                    return { response: response, data: data };
                });
            }, function (err) {
                if (timer !== null) {
                    window.clearTimeout(timer);
                }
                throw err;
            });
    }

    function copyTextToClipboard(text, button) {
        function markCopied() {
            if (!button) {
                return;
            }
            if (button.__copyTimer) {
                window.clearTimeout(button.__copyTimer);
            }
            var prevHtml = button.getAttribute('data-prev-html') || button.innerHTML;
            button.setAttribute('data-prev-html', prevHtml);
            button.classList.add('is-copied');
            button.textContent = 'Copié !';
            button.__copyTimer = window.setTimeout(function () {
                button.classList.remove('is-copied');
                button.innerHTML = prevHtml;
            }, 1500);
        }

        function fallbackCopy() {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            ta.style.left = '-9999px';
            document.body.appendChild(ta);
            ta.select();
            try {
                document.execCommand('copy');
                markCopied();
            } catch (e) {}
            document.body.removeChild(ta);
        }

        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            navigator.clipboard.writeText(text).then(markCopied, fallbackCopy);
        } else {
            fallbackCopy();
        }
    }

    function sendMessage(text) {
        var message = text.trim();
        if (message === '' || sending) {
            return;
        }

        if (message.length > maxLength) {
            appendMessageObj({ id_message: 0, role: 'bot', contenu: 'Votre message dépasse la limite de ' + maxLength + ' caractères.' }, true);
            return;
        }

        removeGreetingIfPresent();
        var tempUserEl = appendMessageObj({ id_message: 0, role: 'user', contenu: message }, false);

        var apiHistory = history.slice(-maxSentHistory).map(function (item) {
            return {
                role: item.role === 'bot' ? 'assistant' : 'user',
                content: item.contenu
            };
        });

        input.value = '';
        resizeInput();
        setSending(true);
        setTyping(true);

        postJson(endpoint, { message: message, history: apiHistory })
            .then(function (result) {
                var data = result.data;
                var ok = result.response.ok && data && data.ok === true;

                if (!ok) {
                    var errorMessage = data && typeof data.message === 'string' && data.message !== ''
                        ? data.message
                        : 'Le chatbot est momentanément indisponible. Réessayez plus tard.';
                    appendMessageObj({ id_message: 0, role: 'bot', contenu: errorMessage }, true);
                    return;
                }

                if (data.user_message && data.user_message.id_message) {
                    var persistedUserEl = createMessageElement(data.user_message, false);
                    tempUserEl.replaceWith(persistedUserEl);
                    history.push(data.user_message);
                }

                if (data.bot_message) {
                    appendMessageObj(data.bot_message, false);
                    history.push(data.bot_message);
                } else if (typeof data.reply === 'string' && data.reply.trim() !== '') {
                    var fallbackBot = { id_message: 0, role: 'bot', contenu: data.reply.trim(), edited_at: null };
                    appendMessageObj(fallbackBot, false);
                    history.push(fallbackBot);
                }
            })
            .catch(function (error) {
                if (error && error.name === 'AbortError') {
                    appendMessageObj({ id_message: 0, role: 'bot', contenu: 'Le chatbot met trop de temps à répondre. Réessayez.' }, true);
                } else {
                    appendMessageObj({ id_message: 0, role: 'bot', contenu: 'Impossible de joindre le chatbot. Vérifiez votre connexion.' }, true);
                }
            })
            .then(function () {
                setTyping(false);
                setSending(false);
                input.focus({ preventScroll: true });
                scrollToBottom();
            });
    }

    function startEdit(msgEl) {
        if (sending || msgEl.querySelector('.chatbot-edit-box')) {
            return;
        }

        var idMessage = parseInt(msgEl.getAttribute('data-message-id') || '0', 10);
        var bubble = msgEl.querySelector('.chatbot-message-bubble');
        var toolbar = msgEl.querySelector('.chatbot-msg-actions');
        if (!bubble || idMessage <= 0) {
            return;
        }

        var originalText = bubble.textContent || '';
        bubble.hidden = true;
        if (toolbar) {
            toolbar.hidden = true;
        }

        var editBox = document.createElement('div');
        editBox.className = 'chatbot-edit-box';

        var textarea = document.createElement('textarea');
        textarea.className = 'chatbot-edit-textarea';
        textarea.value = originalText;
        textarea.maxLength = maxLength;
        textarea.setAttribute('aria-label', 'Modifier votre message');

        var errLine = document.createElement('span');
        errLine.className = 'chatbot-edit-error';
        errLine.hidden = true;

        var controls = document.createElement('div');
        controls.className = 'chatbot-edit-controls';

        var cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.className = 'chatbot-edit-cancel';
        cancelBtn.textContent = 'Annuler';

        var saveBtn = document.createElement('button');
        saveBtn.type = 'button';
        saveBtn.className = 'chatbot-edit-save';
        saveBtn.textContent = 'Enregistrer';

        controls.appendChild(cancelBtn);
        controls.appendChild(saveBtn);
        editBox.appendChild(textarea);
        editBox.appendChild(errLine);
        editBox.appendChild(controls);
        msgEl.insertBefore(editBox, bubble.nextSibling);

        textarea.focus();
        textarea.setSelectionRange(textarea.value.length, textarea.value.length);

        function cancelEdit() {
            editBox.remove();
            bubble.hidden = false;
            if (toolbar) {
                toolbar.hidden = false;
            }
        }

        function saveEdit() {
            var nextText = textarea.value.trim();
            if (nextText === '') {
                errLine.textContent = 'Le message ne peut pas être vide.';
                errLine.hidden = false;
                textarea.focus();
                return;
            }
            if (nextText.length > maxLength) {
                errLine.textContent = 'Maximum ' + maxLength + ' caractères.';
                errLine.hidden = false;
                textarea.focus();
                return;
            }

            errLine.hidden = true;
            saveBtn.disabled = true;
            cancelBtn.disabled = true;
            textarea.disabled = true;

            // Truncate subsequent DOM messages immediately like ChatGPT while regenerating
            var sibling = msgEl.nextElementSibling;
            while (sibling) {
                var toRemove = sibling;
                sibling = sibling.nextElementSibling;
                toRemove.remove();
            }

            setSending(true);
            setTyping(true);

            postJson(updateEndpoint, { id_message: idMessage, contenu: nextText })
                .then(function (result) {
                    var data = result.data;
                    if (!result.response.ok || !data || !data.ok) {
                        var msg = (data && data.message) ? data.message : 'Erreur lors de la modification.';
                        errLine.textContent = msg;
                        errLine.hidden = false;
                        saveBtn.disabled = false;
                        cancelBtn.disabled = false;
                        textarea.disabled = false;
                        return;
                    }

                    editBox.remove();
                    bubble.textContent = data.user_message ? data.user_message.contenu : nextText;
                    bubble.hidden = false;
                    if (toolbar) {
                        toolbar.hidden = false;
                    }

                    if (!msgEl.querySelector('.chatbot-edited-label')) {
                        var editedLabel = document.createElement('span');
                        editedLabel.className = 'chatbot-edited-label';
                        editedLabel.textContent = 'modifié';
                        msgEl.insertBefore(editedLabel, toolbar || null);
                    }

                    // Sync local history array
                    var idx = -1;
                    for (var i = 0; i < history.length; i++) {
                        if (parseInt(history[i].id_message, 10) === idMessage) {
                            idx = i;
                            break;
                        }
                    }
                    if (idx !== -1) {
                        history = history.slice(0, idx + 1);
                        if (data.user_message) {
                            history[idx] = data.user_message;
                        } else {
                            history[idx].contenu = nextText;
                            history[idx].edited_at = new Date().toISOString();
                        }
                    }

                    if (data.bot_message) {
                        appendMessageObj(data.bot_message, false);
                        history.push(data.bot_message);
                    } else if (data.bot_error) {
                        appendMessageObj({ id_message: 0, role: 'bot', contenu: data.bot_error }, true);
                    }
                })
                .catch(function () {
                    errLine.textContent = 'Impossible de joindre le serveur.';
                    errLine.hidden = false;
                    saveBtn.disabled = false;
                    cancelBtn.disabled = false;
                    textarea.disabled = false;
                })
                .then(function () {
                    setTyping(false);
                    setSending(false);
                });
        }

        cancelBtn.addEventListener('click', cancelEdit);
        saveBtn.addEventListener('click', saveEdit);

        textarea.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' || event.key === 'Esc') {
                event.preventDefault();
                event.stopPropagation();
                cancelEdit();
                return;
            }
            if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
                event.preventDefault();
                saveEdit();
            }
        });
    }

    function openConfirmModal(idMessage) {
        if (!confirmModal) {
            return;
        }
        pendingDeleteId = idMessage;
        confirmModal.hidden = false;
        if (confirmCancel) {
            confirmCancel.focus({ preventScroll: true });
        }
    }

    function closeConfirmModal() {
        if (!confirmModal) {
            return;
        }
        pendingDeleteId = 0;
        confirmModal.hidden = true;
    }

    function performDelete(idMessage) {
        if (idMessage <= 0 || sending) {
            return;
        }

        setSending(true);
        postJson(deleteEndpoint, { id_message: idMessage })
            .then(function (result) {
                var data = result.data;
                if (!result.response.ok || !data || !data.ok) {
                    return;
                }

                var deleted = Array.isArray(data.deleted_ids) ? data.deleted_ids.map(Number) : [idMessage];
                deleted.forEach(function (mid) {
                    var node = messages.querySelector('[data-message-id="' + mid + '"]');
                    if (node) {
                        node.remove();
                    }
                });

                history = history.filter(function (item) {
                    return deleted.indexOf(parseInt(item.id_message, 10)) === -1;
                });

                if (history.length === 0) {
                    renderHistory();
                }
            })
            .catch(function () {})
            .then(function () {
                closeConfirmModal();
                setSending(false);
            });
    }

    // Event delegation on messages container (covers existing & newly added messages)
    messages.addEventListener('click', function (event) {
        var btn = event.target.closest('.chatbot-action-btn[data-action]');
        if (!btn) {
            return;
        }

        var msgEl = btn.closest('.chatbot-message');
        if (!msgEl) {
            return;
        }

        var action = btn.getAttribute('data-action');
        var bubble = msgEl.querySelector('.chatbot-message-bubble');
        var idMessage = parseInt(msgEl.getAttribute('data-message-id') || '0', 10);

        if (action === 'copy' && bubble) {
            copyTextToClipboard(bubble.textContent || '', btn);
        } else if (action === 'edit' && idMessage > 0) {
            startEdit(msgEl);
        } else if (action === 'delete' && idMessage > 0) {
            openConfirmModal(idMessage);
        }
    });

    if (confirmCancel) {
        confirmCancel.addEventListener('click', closeConfirmModal);
    }

    if (confirmOk) {
        confirmOk.addEventListener('click', function () {
            performDelete(pendingDeleteId);
        });
    }

    if (confirmModal) {
        confirmModal.addEventListener('click', function (event) {
            if (event.target === confirmModal) {
                closeConfirmModal();
            }
        });
    }

    toggle.addEventListener('click', function () {
        if (isOpen()) {
            closePanel(true);
        } else {
            openPanel();
        }
    });

    close.addEventListener('click', function () {
        closePanel(true);
    });

    document.addEventListener('keydown', function (event) {
        if ((event.key === 'Escape' || event.key === 'Esc') && isOpen()) {
            if (confirmModal && !confirmModal.hidden) {
                closeConfirmModal();
                return;
            }
            closePanel(true);
        }
    });

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        sendMessage(input.value);
    });

    input.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            sendMessage(input.value);
        }
    });

    input.addEventListener('input', function () {
        resizeInput();
    });

    history = loadInitialMessages();
    renderHistory();
    resizeInput();
})();
