(function () {
  'use strict';
  var loadingPrefix = /^(?:loading|saving|submitting|processing|sending|updating|deleting|uploading|refreshing|checking|please\s+wait)\b/i;
  function decorateLoadingText(root) {
    if (!root || root.nodeType !== 1) return;
    var elements = [];
    if (root.matches && root.matches('p,span,small,strong,em,b,button,label,div,h1,h2,h3,h4,h5,td,li')) elements.push(root);
    if (root.querySelectorAll) elements = elements.concat(root.querySelectorAll('p,span,small,strong,em,b,button,label,div,h1,h2,h3,h4,h5,td,li'));
    elements.forEach(function (element) {
      if (element.dataset.loadingIconAdded === 'true') return;
      if (element.closest('#app-loading') || element.closest('[aria-hidden="true"]')) return;
      if (element.closest('select,option,script,style,textarea') || element.children.length) return;
      var textNode = Array.prototype.find.call(element.childNodes, function (node) {
        return node.nodeType === 3 && loadingPrefix.test(node.nodeValue.trim());
      });
      if (!textNode) return;
      var icon = document.createElement('span');
      icon.className = 'inline-loading-icon';
      icon.setAttribute('aria-hidden', 'true');
      element.insertBefore(icon, textNode);
      element.dataset.loadingIconAdded = 'true';
    });
  }
  function start() {
    decorateLoadingText(document.body);
    var observer = new MutationObserver(function (records) {
      records.forEach(function (record) {
        record.addedNodes.forEach(function (node) {
          if (node.nodeType === 1) decorateLoadingText(node);
          else if (node.nodeType === 3 && node.parentElement) decorateLoadingText(node.parentElement);
        });
      });
    });
    observer.observe(document.body, { childList: true, subtree: true });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
  else start();
})();