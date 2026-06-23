var $richEditor, richEditorData;

function afterSendMessage() {
    $richEditor.one('change', function(e) {
        if (richEditorData.editor.core.isEmpty()) e.stopPropagation();
    });
    initMessage();
    $richEditor.trigger('unchange.oc.changeMonitor');
}

function initMessage() {
    richEditorData.setContent('');
    $('.messages-scroll').scrollTop($('.messages-scroll').data('oc.scrollbar').$el.get(0).scrollHeight);
    richEditorData.editor.$el.focus();
}

$(function() {
    $richEditor = $('#RichEditor-formReply-reply');
    richEditorData = $richEditor.data('oc.richEditor');
    richEditorData.options.autoFocus = true;
    initMessage();
});
