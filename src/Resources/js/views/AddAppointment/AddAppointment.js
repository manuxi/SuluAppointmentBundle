// @flow
import React from 'react';
import { action, observable, computed } from 'mobx';
import { observer } from 'mobx-react';
import { Form, withToolbar, resourceFormStoreFactory } from 'sulu-admin-bundle/containers';
import { ResourceStore } from 'sulu-admin-bundle/stores';
import { Requester } from 'sulu-admin-bundle/services';
import { translate } from 'sulu-admin-bundle/utils';
import type { ViewProps } from 'sulu-admin-bundle/containers';
import type { IObservableValue } from 'mobx/lib/mobx';
import formStyles from 'sulu-admin-bundle/views/Form/form.scss';

const RESOURCE_KEY = 'appointments';
const FORM_KEY = 'appointment_details';
const DAY_ROUTE = 'sulu_appointment.day_appointments';
const CALENDAR_ROUTE = 'sulu_appointment.calendar_overview';
const PREFILL_STORAGE_KEY = 'sulu_appointment_prefill';

@observer
class AddAppointment extends React.Component<ViewProps> {
    resourceStore: ResourceStore;
    resourceFormStore: any;
    form: ?Form;
    locale: IObservableValue<string> = observable.box();
    date: IObservableValue<string> = observable.box();
    @observable errors: Array<string> = [];

    constructor(props: ViewProps) {
        super(props);

        const { router } = this.props;

        router.bind('locale', this.locale);
        router.bind('date', this.date);

        this.createStores();
    }

    @action
    createStores() {
        const prefillJson = sessionStorage.getItem(PREFILL_STORAGE_KEY);
        let initialData = {};

        if (prefillJson) {
            try {
                initialData = JSON.parse(prefillJson);
                sessionStorage.removeItem(PREFILL_STORAGE_KEY);
            } catch (e) {
                sessionStorage.removeItem(PREFILL_STORAGE_KEY);
            }
        }

        this.resourceStore = new ResourceStore(
            RESOURCE_KEY,
            undefined,
            { locale: this.locale },
            initialData
        );

        this.resourceFormStore = resourceFormStoreFactory.createFromResourceStore(
            this.resourceStore,
            FORM_KEY
        );

        if (Object.keys(initialData).length === 0) {
            this.loadDefaults();
        }
    }

    @action
    loadDefaults = () => {
        let dateParam = this.date.get();

        if (!dateParam) {
            const hash = window.location.hash;
            const queryIndex = hash.indexOf('?');
            if (queryIndex !== -1) {
                const urlParams = new URLSearchParams(hash.substring(queryIndex));
                dateParam = urlParams.get('date');
            }
        }

        const locale = this.locale.get();
        const timeParam = this.props.router.attributes.time;
        const durationParam = this.props.router.attributes.duration;

        if (dateParam) {
            const d = new Date(dateParam);
            if (!isNaN(d.getTime())) {
                const year = d.getFullYear();
                const month = String(d.getMonth() + 1).padStart(2, '0');
                const day = String(d.getDate()).padStart(2, '0');
                dateParam = `${year}-${month}-${day}`;
            }

            let query = '?date=' + encodeURIComponent(dateParam) + '&locale=' + (locale || 'de');
            if (timeParam) query += '&time=' + encodeURIComponent(timeParam);
            if (durationParam) query += '&duration=' + encodeURIComponent(durationParam);

            Requester.get('/admin/api/appointments/defaults' + query)
                .then(action((items) => {
                    const defaultContext = {isDefaultValue: true};
                    this.resourceFormStore.change('start', items.start, defaultContext);
                    this.resourceFormStore.change('end', items.end, defaultContext);

                    if (items.defaultResource) {
                        this.resourceFormStore.change('resource', items.defaultResource, defaultContext);
                    }
                }))
                .catch((error) => {
                    console.error('Failed to load defaults', error);
                });
        }
    };

    componentWillUnmount() {
        if (this.resourceFormStore) {
            this.resourceFormStore.destroy();
        }
        if (this.resourceStore) {
            this.resourceStore.destroy();
        }
    }

    @computed get locales() {
        const {
            router: {
                route: {
                    options: {
                        locales,
                    },
                },
            },
        } = this.props;

        return locales || ['de', 'en'];
    }

    handleSubmit = () => {
        const { router } = this.props;
        const dateParam = router.attributes.date;

        this.resourceFormStore.save({ action: 'publish' })
            .then(action(() => {
                if (dateParam) {
                    router.navigate(DAY_ROUTE, {
                        locale: this.locale.get(),
                        date: dateParam,
                    });
                } else {
                    router.navigate(CALENDAR_ROUTE, {
                        locale: this.locale.get(),
                    });
                }
            }))
            .catch(action((error) => {
                if (error.detail) {
                    this.errors.push(error.detail);
                } else if (error.message) {
                    this.errors.push(error.message);
                }
            }));
    };

    setFormRef = (form: ?Form) => {
        this.form = form;
    };

    render() {
        if (!this.resourceFormStore) {
            return null;
        }

        return (
            <div className={formStyles.form}>
                <Form
                    onSubmit={this.handleSubmit}
                    ref={this.setFormRef}
                    store={this.resourceFormStore}
                />
            </div>
        );
    }
}

export default withToolbar(AddAppointment, function (this: typeof AddAppointment) {
    const { router } = this.props;
    const locale = this.locale.get();

    return {
        locale: {
            value: locale,
            onChange: action((newLocale) => {
                this.locale.set(newLocale);
            }),
            options: this.locales.map((loc) => ({
                value: loc,
                label: loc,
            })),
        },
        backButton: {
            onClick: () => {
                const dateParam = router.attributes.date;
                if (dateParam) {
                    router.navigate(DAY_ROUTE, {
                        locale: locale,
                        date: dateParam,
                    });
                } else {
                    router.navigate(CALENDAR_ROUTE, { locale: locale });
                }
            },
        },
        items: [
            {
                type: 'button',
                icon: 'su-save',
                label: translate('sulu_admin.save'),
                onClick: () => {
                    if (this.form) {
                        this.form.submit('publish');
                    }
                },
                disabled: false,
            },
        ],
    };
});