// @flow
import React from 'react';
import { action, observable } from 'mobx';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { Requester } from 'sulu-admin-bundle/services';
import DatePicker from 'sulu-admin-bundle/components/DatePicker';
import SingleSelect from 'sulu-admin-bundle/components/SingleSelect';
import styles from './availabilityWizard.scss';

type Props = {
    onClose: () => void,
    onBookSlot: (dateStr: string, timeStr: string, duration: number) => void,
};

@observer
class AvailabilityWizard extends React.Component<Props> {
    @observable loading = false;
    @observable results = []; // Array of { date: string, slots: string[] }
    @observable searched = false;

    @observable loadingSettings = true;
    @observable allowedDays = [];
    @observable daysConfig = {};
    @observable duration = 60;
    @observable startDate = new Date().toISOString().split('T')[0];

    componentDidMount() {
        Requester.get('/admin/api/appointment-settings').then(action((settings) => {
            let bh = settings && settings.businessHours ? settings.businessHours : {};
            const mapDayToIdx = {
                'monday': '1',
                'tuesday': '2',
                'wednesday': '3',
                'thursday': '4',
                'friday': '5',
                'saturday': '6',
                'sunday': '7'
            };

            const allowed = [];
            Object.keys(bh).forEach(dayStr => {
                const dayConfig = bh[dayStr];
                if (dayConfig && dayConfig.enabled === true && Array.isArray(dayConfig.slots) && dayConfig.slots.length > 0) {
                    if (mapDayToIdx[dayStr]) {
                        allowed.push(mapDayToIdx[dayStr]);
                    }
                }
            });

            this.allowedDays = allowed.length > 0 ? allowed : ['1', '2', '3', '4', '5'];

            const newDaysConfig = {};
            this.allowedDays.forEach(day => {
                newDaysConfig[day] = true;
            });
            this.daysConfig = newDaysConfig;
            this.loadingSettings = false;
            this.fetchSlots();
        })).catch(action(() => {
            this.allowedDays = ['1', '2', '3', '4', '5'];
            const newDaysConfig = {};
            this.allowedDays.forEach(day => newDaysConfig[day] = true);
            this.daysConfig = newDaysConfig;
            this.loadingSettings = false;
            this.fetchSlots();
        }));
    }

    @action toggleDay = (dayStr: string) => {
        this.daysConfig = {
            ...this.daysConfig,
            [dayStr]: !this.daysConfig[dayStr]
        };
    };

    @action setDuration = (value: number) => {
        this.duration = value;
    };

    @action setStartDate = (date: ?Date) => {
        if (date) {
            // Format to YYYY-MM-DD taking local timezone into account
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            this.startDate = `${year}-${month}-${day}`;
        }
    };

    @action fetchSlots = () => {
        this.loading = true;
        this.searched = true;

        const activeDays = Object.keys(this.daysConfig).filter(k => this.daysConfig[k]);

        const query = new URLSearchParams({
            startDate: this.startDate,
            duration: String(this.duration),
            days: activeDays.join(','),
        });

        // The endpoint should group by date and return available times
        // Format e.g.: [{ date: '2026-10-24', displayDate: 'Dienstag, 24. Okt', slots: ['09:00', '11:30'] }]
        Requester.get(`/admin/api/appointments/available-slots?${query.toString()}`)
            .then(action((response) => {
                this.results = response.results || [];
                this.loading = false;
            }))
            .catch(action(() => {
                this.results = [];
                this.loading = false;
            }));
    };

    handleBook = (date: string, time: string) => {
        if (this.props.onBookSlot) {
            this.props.onBookSlot(date, time, this.duration);
        }
        this.props.onClose();
    };

    render() {
        const { onClose } = this.props;

        // Find Drawer.Header
        let DrawerHeader = null;
        if (window.suluAdminExtras && window.suluAdminExtras.Drawer && window.suluAdminExtras.Drawer.Header) {
            DrawerHeader = window.suluAdminExtras.Drawer.Header;
        }

        return (
            <div style={{ flex: 1, display: 'flex', flexDirection: 'column', overflow: 'hidden' }}>
                {DrawerHeader ? (
                    <DrawerHeader onClose={onClose}>
                        <div>
                            <div className={styles.headerTitle}>
                                {translate('sulu_appointment.wizard.title')}
                            </div>
                            <div className={styles.headerMeta}>
                                {translate('sulu_appointment.wizard.subtitle')}
                            </div>
                        </div>
                    </DrawerHeader>
                ) : (
                    <div className={styles.header}>
                        <div>
                            <div className={styles.headerTitle}>
                                {translate('sulu_appointment.wizard.title')}
                            </div>
                            <div className={styles.headerMeta}>
                                {translate('sulu_appointment.wizard.subtitle')}
                            </div>
                        </div>
                        <button className={styles.closeButton} onClick={onClose}>{'\u00D7'}</button>
                    </div>
                )}

                {/* Filters */}
                <div className={styles.filters}>
                    <div className={styles.filterGroup}>
                        <span className={styles.filterLabel}>{translate('sulu_appointment.wizard.from_date')}</span>
                        <div style={{ flex: 1 }}>
                            <DatePicker
                                value={this.startDate ? new Date(this.startDate) : undefined}
                                onChange={this.setStartDate}
                                options={{ dateFormat: true, timeFormat: false }}
                            />
                        </div>
                    </div>

                    <div className={styles.filterGroup}>
                        <span className={styles.filterLabel}>{translate('sulu_appointment.wizard.duration')}</span>
                        <div style={{ flex: 1 }}>
                            <SingleSelect value={this.duration} onChange={this.setDuration}>
                                <SingleSelect.Option value={15}>15 {translate('sulu_appointment.wizard.duration_minutes')}</SingleSelect.Option>
                                <SingleSelect.Option value={30}>30 {translate('sulu_appointment.wizard.duration_minutes')}</SingleSelect.Option>
                                <SingleSelect.Option value={45}>45 {translate('sulu_appointment.wizard.duration_minutes')}</SingleSelect.Option>
                                <SingleSelect.Option value={60}>60 {translate('sulu_appointment.wizard.duration_minutes')}</SingleSelect.Option>
                                <SingleSelect.Option value={90}>90 {translate('sulu_appointment.wizard.duration_minutes')}</SingleSelect.Option>
                            </SingleSelect>
                        </div>
                    </div>

                    <div className={styles.filterGroup}>
                        <span className={styles.filterLabel}>{translate('sulu_appointment.wizard.days')}</span>
                        <div className={styles.dayCheckboxes}>
                            {[
                                { k: '1', l: translate('sulu_appointment.wizard.day_1') },
                                { k: '2', l: translate('sulu_appointment.wizard.day_2') },
                                { k: '3', l: translate('sulu_appointment.wizard.day_3') },
                                { k: '4', l: translate('sulu_appointment.wizard.day_4') },
                                { k: '5', l: translate('sulu_appointment.wizard.day_5') },
                                { k: '6', l: translate('sulu_appointment.wizard.day_6') },
                                { k: '7', l: translate('sulu_appointment.wizard.day_7') }
                            ].filter(d => this.allowedDays.includes(d.k)).map(d => (
                                <div
                                    key={d.k}
                                    className={`${styles.dayCheckbox} ${this.daysConfig[d.k] ? styles.active : ''}`}
                                    onClick={() => this.toggleDay(d.k)}
                                >
                                    {d.l}
                                </div>
                            ))}
                        </div>
                    </div>

                    <button
                        className={styles.searchButton}
                        onClick={this.fetchSlots}
                        disabled={this.loading || Object.keys(this.daysConfig).filter(k => this.daysConfig[k]).length === 0}
                    >
                        {this.loading ? translate('sulu_appointment.wizard.searching') : translate('sulu_appointment.wizard.search')}
                    </button>
                </div>

                {/* Results List */}
                <div className={styles.results}>
                    {this.loading && (
                        <div className={styles.loadingState}>
                            {translate('sulu_appointment.wizard.searching')} ...
                        </div>
                    )}

                    {!this.loading && this.searched && this.results.length === 0 && (
                        <div className={styles.emptyState}>
                            {translate('sulu_appointment.wizard.no_results')}
                        </div>
                    )}

                    {!this.loading && this.results.map((group, idx) => (
                        <div key={idx} className={styles.dateGroup}>
                            <div className={styles.dateHeader}>
                                {group.displayDate}
                            </div>
                            <div className={styles.slotButtons}>
                                {group.slots.map(time => (
                                    <button
                                        key={time}
                                        className={styles.slotButton}
                                        onClick={() => this.handleBook(group.date, time)}
                                    >
                                        {time}
                                    </button>
                                ))}
                            </div>
                        </div>
                    ))}
                </div>
            </div>
        );
    }
}

export default AvailabilityWizard;
