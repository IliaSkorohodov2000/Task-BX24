(function() {
    BX.ready(function() {
        const checkboxes = document.querySelectorAll('.js-lead-checkbox');
        checkboxes.forEach(function(checkbox) {
            BX.bind(checkbox, 'change', function() {
                const leadId = this.dataset.leadId;
                const value = this.checked ? 'Y' : 'N';

                var container = document.querySelector('.lead-list');
                var signedParams = container.dataset.signedParams;

                checkbox.disabled = true;

                BX.ajax.runComponentAction('custom:crm.lead.list', 'toggleChecked', {
                    mode: 'class',
                    signedParameters: signedParams,
                    data: {
                        leadId: leadId,
                        value: value,
                    },
                }).then(function(response) {
                    console.log('Updated', response.data);
                    checkbox.disabled = false;
                }).catch(function(response) {
                    this.checked = !this.checked;
                    console.error('Error', response.errors);
                    if (response.errors && response.errors.length > 0) {
                        alert('Ошибка: ' + response.errors[0].message);
                    }
                }.bind(this));
            });
        });
    });
})();