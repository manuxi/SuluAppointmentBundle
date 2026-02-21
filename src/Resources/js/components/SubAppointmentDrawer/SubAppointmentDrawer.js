// @flow
import React from 'react';
import ReactDOM from 'react-dom';
import {action, observable} from 'mobx';
import {observer} from 'mobx-react';
import {translate} from 'sulu-admin-bundle/utils';
import Requester from 'sulu-admin-bundle/services/Requester';
import ResourceStore from 'sulu-admin-bundle/stores/ResourceStore';
import {resourceFormStoreFactory} from 'sulu-admin-bundle/containers/Form';
import FormOverlay from 'sulu-admin-bundle/containers/FormOverlay';
import styles from './subAppointmentDrawer.scss';

const SUB_STATUSES = [
    {key: 'waiting', icon: '⏳', color: '#2196f3', bg: 'rgba(33,150,243,0.12)'},
    {key: 'in_treatment', icon: '🔄', color: '#ff9800', bg: 'rgba(255,152,0,0.12)'},
    {key: 'paused', icon: '⏸️', color: '#9c27b0', bg: 'rgba(156,39,176,0.12)'},
    {key: 'completed', icon: '✅', color: '#4caf50', bg: 'rgba(76,175,80,0.12)'},
    {key: 'cancelled', icon: '❌', color: '#f44336', bg: 'rgba(244,67,54,0.12)'},
];

const RESOURCE_KEY = 'sub_appointments';
const FORM_KEY = 'sub_appointment_details';

type SubAppointmentData = {
    id: number,
    appointmentId: string,
    resource: number,
    resourceName: ?string,
    resourceType: ?string,
    resourceColor: ?string,
    resourceIcon: ?string,
    start: ?string,
    end: ?string,
    startTime: ?string,
    endTime: ?string,
    status: string,
    sortOrder: number,
    notes: ?string,
};

type Props = {|
    appointmentId: ?string,
    appointmentTitle: ?string,
    appointmentStatus: ?string,
    appointmentStart: ?string,
    appointmentEnd: ?string,
    statusColor: ?string,
    open: boolean,
    onClose: () => void,
|};

@observer
class SubAppointmentDrawer extends React.Component<Props> {
    @observable subAppointments: SubAppointmentData[] = [];
    @observable loading: boolean = false;
    @observable progress: number = 0;
    @observable openStatusMenuId: ?number = null;
    @observable dragIndex: ?number = null;
    @observable dragOverIndex: ?number = null;

    @observable.ref formStore = null;
    @observable.ref resourceStore = null;
    @observable editOverlayOpen: boolean = false;

    componentDidMount() {
        document.addEventListener('keydown', this.handleEscape);
    }

    componentWillUnmount() {
        document.removeEventListener('keydown', this.handleEscape);
        this.destroyFormStore();
    }

    componentDidUpdate(prevProps: Props) {
        if (this.props.open && !prevProps.open && this.props.appointmentId) {
            this.loadSubAppointments();
        }
        if (!this.props.open && prevProps.open) {
            this.resetState();
        }
    }

    handleEscape = (e: KeyboardEvent) => {
        if (e.key === 'Escape') {
            if (this.editOverlayOpen) {
                this.handleOverlayClose();
            } else if (this.props.open) {
                this.props.onClose();
            }
        }
    };

    @action resetState() {
        this.openStatusMenuId = null;
        this.dragIndex = null;
        this.dragOverIndex = null;
        this.destroyFormStore();
    }

    @action loadSubAppointments() {
        const {appointmentId} = this.props;
        if (!appointmentId) return;

        this.loading = true;
        Requester.get(`/admin/api/sub-appointments?appointmentId=${appointmentId}`)
            .then(action((response) => {
                this.subAppointments = response._embedded?.sub_appointments || [];
                this.progress = response.progress || 0;
                this.loading = false;
            }))
            .catch(action(() => {
                this.subAppointments = [];
                this.loading = false;
            }));
    }

    // =========================================================
    // Embedded FormOverlay
    // =========================================================

    @action openFormOverlay = (subId: ?number) => {
        const {appointmentId} = this.props;
        if (!appointmentId) return;

        this.destroyFormStore();

        const options = {appointmentId};

        this.resourceStore = new ResourceStore(RESOURCE_KEY, subId || undefined, {}, options);
        this.formStore = resourceFormStoreFactory.createFromResourceStore(
            this.resourceStore,
            FORM_KEY,
            options,
        );
        this.editOverlayOpen = true;
    };

    @action handleOverlayConfirm = () => {
        this.destroyFormStore();
        this.editOverlayOpen = false;
        this.loadSubAppointments();
    };

    @action handleOverlayClose = () => {
        this.destroyFormStore();
        this.editOverlayOpen = false;
    };

    destroyFormStore() {
        if (this.formStore && typeof this.formStore.destroy === 'function') {
            this.formStore.destroy();
        }
        if (this.resourceStore) {
            this.resourceStore.destroy();
        }
        this.formStore = null;
        this.resourceStore = null;
    }

    handleCardClick = (sub: SubAppointmentData) => {
        this.openFormOverlay(sub.id);
    };

    handleAddClick = () => {
        this.openFormOverlay(null);
    };

    // =========================================================
    // Status change
    // =========================================================

    @action handleStatusChange = (subId: number, newStatus: string) => {
        this.openStatusMenuId = null;

        Requester.patch(
            `/admin/api/sub-appointments/${subId}/status`,
            {status: newStatus}
        ).then(action((updatedSub) => {
            const idx = this.subAppointments.findIndex(s => s.id === subId);
            if (idx !== -1) {
                this.subAppointments[idx] = updatedSub;
            }
            this.recalcProgress();
        }));
    };

    @action toggleStatusMenu = (subId: number, e: SyntheticEvent<>) => {
        e.stopPropagation();
        this.openStatusMenuId = this.openStatusMenuId === subId ? null : subId;
    };

    @action closeStatusMenu = () => {
        this.openStatusMenuId = null;
    };

    @action recalcProgress() {
        const total = this.subAppointments.length;
        if (total === 0) {
            this.progress = 0;
            return;
        }
        const completed = this.subAppointments.filter(s => s.status === 'completed').length;
        this.progress = Math.round((completed / total) * 100);
    }

    // =========================================================
    // Drag and drop
    // =========================================================

    @action handleDragStart = (index: number) => {
        this.dragIndex = index;
    };

    @action handleDragOver = (index: number, e: SyntheticDragEvent<>) => {
        e.preventDefault();
        this.dragOverIndex = index;
    };

    @action handleDrop = (index: number) => {
        const {appointmentId} = this.props;
        if (this.dragIndex === null || this.dragIndex === index || !appointmentId) {
            this.dragIndex = null;
            this.dragOverIndex = null;
            return;
        }

        const items = [...this.subAppointments];
        const [dragged] = items.splice(this.dragIndex, 1);
        items.splice(index, 0, dragged);

        this.subAppointments = items;
        this.dragIndex = null;
        this.dragOverIndex = null;

        const ids = items.map(s => s.id);
        Requester.put(
            `/admin/api/sub-appointments/reorder`,
            {ids, appointmentId}
        );
    };

    @action handleDragEnd = () => {
        this.dragIndex = null;
        this.dragOverIndex = null;
    };

    // =========================================================
    // Helpers
    // =========================================================

    getStatusInfo(status: string) {
        return SUB_STATUSES.find(s => s.key === status) || SUB_STATUSES[0];
    }

    formatTime(start: ?string, end: ?string): string {
        const parts = [];
        if (start) parts.push(start);
        if (end) parts.push(end);
        return parts.join(' – ');
    }

    // =========================================================
    // Render helpers
    // =========================================================

    renderStatusBadge(sub: SubAppointmentData) {
        const info = this.getStatusInfo(sub.status);
        return (
            <div style={{position: 'relative'}}>
                <button
                    className={styles.statusBadge}
                    onClick={(e) => this.toggleStatusMenu(sub.id, e)}
                    style={{
                        background: info.bg,
                        color: info.color,
                        borderColor: info.color,
                    }}
                    title={translate('sulu_appointment.sub_status.' + sub.status)}
                >
                    <span>{info.icon}</span>
                </button>
                {this.openStatusMenuId === sub.id && (
                    <div className={styles.statusMenu}>
                        {SUB_STATUSES.map((s) => (
                            <button
                                key={s.key}
                                className={styles.statusMenuItem}
                                onClick={(e) => {
                                    e.stopPropagation();
                                    this.handleStatusChange(sub.id, s.key);
                                }}
                                style={{
                                    background: sub.status === s.key ? s.bg : 'transparent',
                                    color: s.color,
                                }}
                            >
                                <span>{s.icon}</span>
                                <span>{translate('sulu_appointment.sub_status.' + s.key)}</span>
                            </button>
                        ))}
                    </div>
                )}
            </div>
        );
    }

    renderSubCard(sub: SubAppointmentData, index: number) {
        const isDragging = this.dragIndex === index;
        const isDragOver = this.dragOverIndex === index;

        const cardClasses = [styles.subCard];
        if (isDragging) cardClasses.push(styles.dragging);
        if (isDragOver) cardClasses.push(styles.dragOver);

        return (
            <div
                key={sub.id}
                className={cardClasses.join(' ')}
                draggable
                onClick={() => this.handleCardClick(sub)}
                onDragEnd={this.handleDragEnd}
                onDragOver={(e) => this.handleDragOver(index, e)}
                onDragStart={() => this.handleDragStart(index)}
                onDrop={() => this.handleDrop(index)}
            >
                <div className={styles.dragHandle} title="Drag to reorder">⠿</div>
                <div className={styles.orderNumber}>{index + 1}</div>
                <div className={styles.cardContent}>
                    <div className={styles.cardRow}>
                        {sub.resourceIcon && (
                            <span
                                className={styles.resourceIcon}
                                style={{color: sub.resourceColor || '#666'}}
                            >
                                {sub.resourceIcon}
                            </span>
                        )}
                        <span className={styles.resourceName}>
                            {sub.resourceName || '–'}
                        </span>
                        <span className={styles.timeRange}>
                            {this.formatTime(sub.startTime, sub.endTime)}
                        </span>
                    </div>
                    {sub.notes && (
                        <div className={styles.cardNotes}>{sub.notes}</div>
                    )}
                </div>
                {this.renderStatusBadge(sub)}
                <button
                    className={styles.editButton}
                    onClick={(e) => {
                        e.stopPropagation();
                        this.openFormOverlay(sub.id);
                    }}
                    title={translate('sulu_admin.edit')}
                >
                    ✏️
                </button>
            </div>
        );
    }

    render() {
        const {
            open,
            onClose,
            appointmentTitle,
            appointmentStatus,
            appointmentStart,
            appointmentEnd,
            statusColor,
        } = this.props;

        const progressColor = this.progress >= 100 ? '#4caf50' : '#2196f3';

        const drawerClasses = [styles.drawer];
        if (open) drawerClasses.push(styles.drawerOpen);

        const drawer = (
            <div>
                {open && !this.editOverlayOpen && (
                    <div
                        className={styles.backdrop}
                        onClick={() => {
                            if (!this.editOverlayOpen) {
                                onClose();
                            }
                        }}
                    />
                )}
                {!this.editOverlayOpen && (
                    <div className={drawerClasses.join(' ')}>
                        {/* Header */}
                        <div className={styles.header} style={{borderLeftColor: statusColor || '#52b6ca'}}>
                            <div className={styles.headerContent}>
                                <div className={styles.headerTitle}>
                                    {appointmentTitle || translate('sulu_appointment.sub_appointments')}
                                </div>
                                <div className={styles.headerMeta}>
                                    {appointmentStatus && (
                                        <span className={styles.headerStatus}>
                                            <span
                                                className={styles.statusDot}
                                                style={{backgroundColor: statusColor}}
                                            />
                                            {translate('sulu_appointment.status.' + appointmentStatus)}
                                        </span>
                                    )}
                                    {appointmentStart && (
                                        <span className={styles.headerTime}>
                                            {new Date(appointmentStart).toLocaleTimeString('de', {hour: '2-digit', minute: '2-digit'})}
                                            {appointmentEnd && (
                                                <span>
                                                    {' – '}
                                                    {new Date(appointmentEnd).toLocaleTimeString('de', {hour: '2-digit', minute: '2-digit'})}
                                                </span>
                                            )}
                                        </span>
                                    )}
                                </div>
                            </div>
                            <button className={styles.closeButton} onClick={onClose}>×</button>
                        </div>

                        {/* Progress */}
                        <div className={styles.progressSection}>
                            <div className={styles.progressLabel}>
                                <span>{translate('sulu_appointment.sub_appointment.progress')}</span>
                                <span>{this.progress}%</span>
                            </div>
                            <div className={styles.progressBar}>
                                <div
                                    className={styles.progressFill}
                                    style={{
                                        width: this.progress + '%',
                                        backgroundColor: progressColor,
                                    }}
                                />
                            </div>
                        </div>

                        {/* Toolbar */}
                        <div className={styles.toolbar}>
                            <button
                                className={styles.addButton}
                                onClick={this.handleAddClick}
                            >
                                + {translate('sulu_appointment.sub_appointment.add')}
                            </button>
                        </div>

                        {/* List */}
                        <div className={styles.subList}>
                            {this.loading && (
                                <div className={styles.loadingIndicator}>
                                    {translate('sulu_admin.loading')}
                                </div>
                            )}
                            {!this.loading && this.subAppointments.length === 0 && (
                                <div className={styles.emptyState}>
                                    {translate('sulu_appointment.sub_appointment.none')}
                                </div>
                            )}
                            {!this.loading && this.subAppointments.map((sub, index) =>
                                this.renderSubCard(sub, index)
                            )}
                        </div>
                    </div>
                )}
                {/* Embedded FormOverlay */}
                {this.editOverlayOpen && this.formStore && (
                    <FormOverlay
                        confirmDisabled={this.formStore.dirty === undefined ? true : !this.formStore.dirty}
                        confirmText={translate('sulu_admin.save')}
                        formStore={this.formStore}
                        onClose={this.handleOverlayClose}
                        onConfirm={this.handleOverlayConfirm}
                        open={true}
                        size="small"
                        title={
                            this.resourceStore && this.resourceStore.id
                                ? translate('sulu_admin.edit')
                                : translate('sulu_admin.create')
                        }
                    />
                )}
            </div>
        );

        return ReactDOM.createPortal(drawer, document.body);
    }
}

export default SubAppointmentDrawer;