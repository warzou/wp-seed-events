(function (window) {
    'use strict';

    var vendor = window.vendor || {};
    var hooks = vendor.wp && vendor.wp.hooks;
    var React = vendor.React;
    var data = window.WpSeedEventsDiviEventResultsConditionData || {};
    var conditionName = 'wpSeedEventsHasResults';
    var label = 'WP Seed Events — Événements disponibles';
    var currentTypeConditionName = 'wpSeedEventsCurrentEventHasType';
    var currentStatusName = 'wpSeedEventsCurrentEventHasStatus';
    var currentDatesName = 'wpSeedEventsCurrentEventHasDates';
    var currentStatusLabel = 'WPSEvents — Statut de l’événement courant';
    var currentDatesLabel = 'WPSEvents — Dates de l’événement courant disponibles';
    var currentStatuses = Array.isArray(data.currentEventStatuses) ? data.currentEventStatuses : [];
    var currentTypeLabel = 'WPSEvents — Type de l’événement courant';
    var eventTypes = Array.isArray(data.eventTypes) ? data.eventTypes : [];
    var currentEventTypes = Array.isArray(data.currentEventTypes) ? data.currentEventTypes : [];

    if (!hooks || !React) {
        return;
    }

    function updateSetting(setItem, key, value) {
        setItem(function (item) {
            var nextSettings = Object.assign({}, item.conditionSettings || {});
            nextSettings[key] = value;
            return Object.assign({}, item, { conditionSettings: nextSettings });
        });
    }

    function field(labelText, control) {
        return React.createElement(
            'label',
            { style: { display: 'block', marginBottom: '14px' } },
            React.createElement('span', { style: { display: 'block', fontWeight: 600, marginBottom: '6px' } }, labelText),
            control
        );
    }

    function ResultsSettings(props) {
        var settings = props.item.conditionSettings || {};
        var selectedTypes = Array.isArray(settings.eventTypes) ? settings.eventTypes.map(String) : [];
        var resultCount = Number.parseInt(settings.resultCount, 10);
        resultCount = Number.isFinite(resultCount) ? Math.max(0, resultCount) : 1;

        return React.createElement(
            'div',
            null,
            field('Statut temporel', React.createElement(
                'select',
                {
                    value: settings.eventStatus || 'upcoming',
                    onChange: function (event) { updateSetting(props.setItem, 'eventStatus', event.target.value); },
                    style: { width: '100%' }
                },
                React.createElement('option', { value: 'upcoming' }, 'À venir'),
                React.createElement('option', { value: 'to_schedule' }, 'À programmer'),
                React.createElement('option', { value: 'past' }, 'Passés'),
                React.createElement('option', { value: 'upcoming_or_past' }, 'À venir ou passés'),
                React.createElement('option', { value: 'all' }, 'Tous')
            )),
            field('Types d’événement', React.createElement(
                'div',
                null,
                eventTypes.length === 0
                    ? React.createElement('span', null, 'Tous les types')
                    : eventTypes.map(function (option) {
                        var value = String(option.value);
                        return React.createElement(
                            'label',
                            { key: value, style: { display: 'block', marginBottom: '6px' } },
                            React.createElement('input', {
                                type: 'checkbox',
                                checked: selectedTypes.indexOf(value) !== -1,
                                onChange: function (event) {
                                    var next = event.target.checked
                                        ? selectedTypes.concat([value])
                                        : selectedTypes.filter(function (selected) { return selected !== value; });
                                    updateSetting(props.setItem, 'eventTypes', next);
                                }
                            }),
                            ' ',
                            option.label
                        );
                    })
            )),
            field('Épinglage', React.createElement(
                'select',
                {
                    value: settings.eventPinned || 'all',
                    onChange: function (event) { updateSetting(props.setItem, 'eventPinned', event.target.value); },
                    style: { width: '100%' }
                },
                React.createElement('option', { value: 'all' }, 'Tous'),
                React.createElement('option', { value: 'featured_only' }, 'Uniquement les événements épinglés'),
                React.createElement('option', { value: 'exclude_featured' }, 'Exclure les événements épinglés')
            )),
            field('Mode d’organisation', React.createElement(
                'select',
                {
                    value: settings.eventOrganizationMode || 'all',
                    onChange: function (event) { updateSetting(props.setItem, 'eventOrganizationMode', event.target.value); },
                    style: { width: '100%' }
                },
                React.createElement('option', { value: 'all' }, 'Tous'),
                React.createElement('option', { value: 'organized' }, 'Organisé par nous'),
                React.createElement('option', { value: 'participating' }, 'Nous participons')
            )),
            field('Nombre de résultats', React.createElement(
                'div',
                { style: { display: 'grid', gridTemplateColumns: 'minmax(0, 1fr) 88px', gap: '8px' } },
                React.createElement(
                    'select',
                    {
                        value: settings.resultCountOperator || 'at_least',
                        onChange: function (event) { updateSetting(props.setItem, 'resultCountOperator', event.target.value); }
                    },
                    React.createElement('option', { value: 'at_least' }, 'Au moins'),
                    React.createElement('option', { value: 'equals' }, 'Exactement'),
                    React.createElement('option', { value: 'greater_than' }, 'Plus de')
                ),
                React.createElement('input', {
                    type: 'number',
                    min: 0,
                    step: 1,
                    value: resultCount,
                    onChange: function (event) {
                        var next = Number.parseInt(event.target.value, 10);
                        updateSetting(props.setItem, 'resultCount', Number.isFinite(next) ? Math.max(0, next) : 0);
                    }
                })
            ))
        );
    }

    function CurrentEventTypeSettings(props) {
        var settings = props.item.conditionSettings || {};
        var selectedTypes = Array.isArray(settings.eventTypes) ? settings.eventTypes.map(String) : [];

        return field('Types d’événement', React.createElement(
            'div',
            null,
            currentEventTypes.length === 0
                ? React.createElement('span', null, 'Aucun type actif')
                : currentEventTypes.map(function (option) {
                    var value = String(option.value);
                    return React.createElement(
                        'label',
                        { key: value, style: { display: 'block', marginBottom: '6px' } },
                        React.createElement('input', {
                            type: 'checkbox',
                            checked: selectedTypes.indexOf(value) !== -1,
                            onChange: function (event) {
                                var next = event.target.checked
                                    ? selectedTypes.concat([value])
                                    : selectedTypes.filter(function (selected) { return selected !== value; });
                                updateSetting(props.setItem, 'eventTypes', next);
                            }
                        }),
                        ' ',
                        option.label
                    );
                })
        ));
    }

    function DisplayRule(props) {
        var settings = props.item.conditionSettings || {};
        return field('Afficher lorsque', React.createElement('select', {
            value: settings.displayRule || 'is',
            onChange: function(event) { updateSetting(props.setItem, 'displayRule', event.target.value); }
        }, React.createElement('option', {value:'is'}, 'La condition est satisfaite'), React.createElement('option', {value:'not'}, 'La condition n’est pas satisfaite')));
    }
    function CurrentEventStatusSettings(props) {
        var settings = props.item.conditionSettings || {};
        var selected = Array.isArray(settings.eventStatuses) ? settings.eventStatuses : [];
        return React.createElement('div', null, React.createElement(DisplayRule, props), field('Statuts canoniques', React.createElement('div', null, currentStatuses.map(function(option) {
            return React.createElement('label', {key: option.value}, React.createElement('input', {
                type: 'checkbox', checked: selected.indexOf(option.value) !== -1,
                onChange: function(event) { updateSetting(props.setItem, 'eventStatuses', event.target.checked ? selected.concat([option.value]) : selected.filter(function(value) { return value !== option.value; })); }
            }), ' ', option.label);
        }))));
    }
    function CurrentEventDatesSettings(props) {
        var settings = props.item.conditionSettings || {};
        return React.createElement('div', null, React.createElement(DisplayRule, props),
            field('Sélection canonique', React.createElement('select', {value: settings.dateSelection || 'all_upcoming', onChange: function(event) { updateSetting(props.setItem, 'dateSelection', event.target.value); }},
                [['all_upcoming','Toutes les séances à venir'],['all_past','Toutes les séances passées'],['all','Toutes les séances datées'],['next','Prochaine séance active'],['first','Première séance'],['last','Dernière séance']].map(function(option) { return React.createElement('option', {key:option[0],value:option[0]},option[1]); }))),
            field('Inclure les séances annulées', React.createElement('input', {type:'checkbox', checked: settings.includeCancelled === 'on', onChange:function(event) { updateSetting(props.setItem,'includeCancelled',event.target.checked ? 'on' : 'off'); }})));
    }

    hooks.addFilter(
        'divi.fieldLibrary.conditionalDisplay.conditionsStore',
        'wp-seed-events/event-results/conditions-store',
        function (conditions) {
            var next = conditions.slice();

            if (!next.some(function (condition) { return condition.name === conditionName; })) {
                next.push({ name: conditionName, label: label, category: 'postInfo' });
            }

            if (!next.some(function (condition) { return condition.name === currentTypeConditionName; })) {
                next.push({ name: currentTypeConditionName, label: currentTypeLabel, category: 'postInfo' });
            }

            [[currentStatusName,currentStatusLabel],[currentDatesName,currentDatesLabel]].forEach(function(option) { if(!next.some(function(condition) { return condition.name === option[0]; })) next.push({name:option[0],label:option[1],category:"postInfo"}); });
            return next;
        }
    );

    hooks.addFilter(
        'divi.fieldLibrary.conditionalDisplay.initialCustomItemEdit',
        'wp-seed-events/event-results/initial-item',
        function (item, selectedName, id, operator) {
            if (selectedName === currentStatusName || selectedName === currentDatesName) {
                return { id: id, conditionName: selectedName, operator: operator, conditionSettings: { displayRule:'is', enableCondition:'on', adminLabel: selectedName === currentStatusName ? currentStatusLabel : currentDatesLabel, eventStatuses:[], dateSelection:'all_upcoming', includeCancelled:'off' } };
            }
            if (conditionName !== selectedName && currentTypeConditionName !== selectedName) {
                return item;
            }

            if (currentTypeConditionName === selectedName) {
                return {
                    id: id,
                    conditionName: currentTypeConditionName,
                    conditionSettings: {
                        displayRule: 'is',
                        enableCondition: 'on',
                        adminLabel: currentTypeLabel,
                        eventTypes: []
                    },
                    operator: operator
                };
            }

            return {
                id: id,
                conditionName: conditionName,
                conditionSettings: {
                    displayRule: 'is',
                    enableCondition: 'on',
                    adminLabel: label,
                    eventStatus: 'upcoming',
                    eventTypes: [],
                    eventPinned: 'all',
                    eventOrganizationMode: 'all',
                    resultCountOperator: 'at_least',
                    resultCount: 1
                },
                operator: operator
            };
        }
    );

    hooks.addFilter(
        'divi.fieldLibrary.conditionalDisplay.customSettingsComponent',
        'wp-seed-events/event-results/settings',
        function (component, item, setItem) {
            if (!item) {
                return component;
            }

            if (conditionName === item.conditionName) {
                return React.createElement(ResultsSettings, { item: item, setItem: setItem });
            }

            if (currentTypeConditionName === item.conditionName) {
                return React.createElement(CurrentEventTypeSettings, { item: item, setItem: setItem });
            }

            if (currentStatusName === item.conditionName) return React.createElement(CurrentEventStatusSettings, {item:item,setItem:setItem});
            if (currentDatesName === item.conditionName) return React.createElement(CurrentEventDatesSettings, {item:item,setItem:setItem});
            return component;
        }
    );

    hooks.addFilter(
        'divi.fieldLibrary.conditionalDisplay.tooltips.customTooltip',
        'wp-seed-events/event-results/tooltip',
        function (tooltip, selectedName) {
            if (conditionName === selectedName) {
                return 'Afficher selon le nombre d’événements correspondant à la collection.';
            }

            if (currentStatusName === selectedName) return 'Statut canonique de l’événement courant (V2).';
            if (currentDatesName === selectedName) return 'Masquer le groupe complet si la sélection canonique de dates est vide.';
            return currentTypeConditionName === selectedName
                ? 'Afficher lorsque l’événement courant possède au moins un des types sélectionnés.'
                : tooltip;
        }
    );
}(window));
