// @flow
import React from 'react';
import ReactDOM from 'react-dom';
import {action, observable, computed} from 'mobx';
import {observer} from 'mobx-react';
import Icon from 'sulu-admin-bundle/components/Icon';
import Requester from 'sulu-admin-bundle/services/Requester';
import {translate} from 'sulu-admin-bundle/utils';
import styles from './SubAppointmentDrawer.scss';

const SUB_STATUSES = [
    {key: 'waiting', icon: '⏳', color: '#2196f3', bg: 'rgba(33,150,243,0.12)'},
    {key: 'in_treatment', icon: '🔄', color: '#ff9800', bg: 'rgba(255,152,0,0.12)'},
    {key: 'paused', icon: '⏸️', color: '#9c27b0', bg: 'rgba(156,39,176,0.12)'},
    {key: 'completed', icon: '✅', color: '#4caf50', bg: 'rgba(76,175,80,0.12)'},
    {key: 'cancelled', icon: '❌', color: '#f44336', bg: 'rgba(244,67,54,0.12)'},
];

type SubAppointmentData = {
    id: number,
    appointmentId: string,
    resource: number,
    resourceName: string,
    resourceType: string,
    resourceColor: string,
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
    onNavigateToDetail: ?(appointmentId: string, subId: number) => void,
    onNavigateToAdd: ?(appointmentId: string) => void,
|};

@observer
class SubAppointmentDrawer extends React.Component<Props> {
    @observable subAppointments: SubAppointmentData[] = [];
    @observable loading: boolean = false;
    @observable progress: number = 0;
    @observable openStatusMenuId: ?number = null;
    @observable dragIndex: ?number = null;
    @observable dragOverIndex: ?number = null;

    componentDidMount() {
        document.addEventListener('keydown', this.handleEscape);
    }

    componentWillUnmount() {
        document.removeEventListener('keydown', this.handleEscape);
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
        if (e.key === 'Escape' && this.props.open) {
            this.props.onClose();
        }
    };

    @action
    resetState() {
        this.openStatusMenuId = null;
        this.dragIndex = null;
        this.dragOverIndex = null;
    }

    @action
    loadSubAppointments() {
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

    @action
    handleStatusChange = (subId: number, newStatus: string) => {
        const {appointmentId} = this.props;
        if (!appointmentId) return;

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

    @action
    toggleStatusMenu = (subId: number, e: SyntheticEvent<>) => {
        e.stopPropagation();
        this.openStatusMenuId = this.openStatusMenuId === subId ? null : subId;
    };

    @action
    closeStatusMenu = () => {
        this.openStatusMenuId = null;
    };

    @action
    recalcProgress() {
        const total = this.subAppointments.length;
        if (total === 0) {
            this.progress = 0;
            return;
        }
        const completed = this.subAppointments.filter(s => s.status === 'completed').length;
        this.progress = Math.round((completed / total) * 100);
    }

    // Drag and drop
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

    handleCardClick = (sub: SubAppointmentData) => {
        const {onNavigateToDetail, appointmentId} = this.props;
        if (onNavigateToDetail && appointmentId) {
            onNavigateToDetail(appointmentId, sub.id);
        }
    };

    handleAddClick = () => {
        const {onNavigateToAdd, appointmentId} = this.props;
        if (onNavigateToAdd && appointmentId) {
            onNavigateToAdd(appointmentId);
        }
    };

    getStatusInfo(status: string) {
        return SUB_STATUSES.find(s => s.key === status) || SUB_STATUSES[0];
    }

    formatTime(start: ?string, end: ?string): string {
        const parts = [];
        if (start) parts.push(start);
        if (end) parts.push(end);
        return parts.join(' – ');
    }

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
                    type="button"
                >
                    <span>{info.icon}</span>
                    <span>{translate('sulu_appointment.sub_status.' + sub.status)}</span>
                </button>
                {this.openStatusMenuId === sub.id && (
                    <div className={styles.statusMenu}>
                        {SUB_STATUSES.map((s) => (
                            <button
                                className={
                                    styles.statusMenuItem
                                    + (sub.status === s.key ? ' ' + styles.statusMenuItemActive : '')
                                }
                                key={s.key}
                                onClick={() => this.handleStatusChange(sub.id, s.key)}
                                type="button"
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
        const cardClass = [
            styles.subCard,
            isDragging ? styles.subCardDragging : '',
            sub.status === 'completed' ? styles.subCardCompleted : '',
            sub.status === 'cancelled' ? styles.subCardCancelled : '',
        ].filter(Boolean).join(' ');

        return (
            <div
                className={cardClass}
                draggable={true}
                key={sub.id}
                onDragEnd={this.handleDragEnd}
                onDragOver={(e) => this.handleDragOver(index, e)}
                onDragStart={() => this.handleDragStart(index)}
                onDrop={() => this.handleDrop(index)}
            >
                <div className={styles.dragHandle}>
                    <Icon name="su-sort" />
                </div>
                <span className={styles.subCardOrder}>{index + 1}</span>
                <div
                    className={styles.subCardContent}
                    onClick={() => this.handleCardClick(sub)}
                    role="button"
                    tabIndex={0}
                >
                    <div className={styles.subCardResource}>
                        {sub.resourceIcon && (
                            <span className={styles.resourceIcon}>{sub.resourceIcon}</span>
                        )}
                        <span className={styles.resourceName}>{sub.resourceName}</span>
                        {sub.resourceColor && (
                            <span
                                className={styles.resourceColor}
                                style={{backgroundColor: sub.resourceColor}}
                            />
                        )}
                    </div>
                    <div className={styles.subCardTime}>
                        {this.formatTime(sub.startTime, sub.endTime) || '—'}
                    </div>
                    {sub.notes && (
                        <div className={styles.subCardNotes}>{sub.notes}</div>
                    )}
                </div>
                <div className={styles.subCardActions}>
                    {this.renderStatusBadge(sub)}
                    <button
                        className={styles.editButton}
                        onClick={() => this.handleCardClick(sub)}
                        title={translate('sulu_admin.edit')}
                        type="button"
                    >
                        <Icon name="su-pen" />
                    </button>
                </div>
            </div>
        );
    }

    renderContent() {
        if (this.loading) {
            return (
                <div className={styles.loading}>
                    <div className={styles.spinner} />
                    <div>{translate('sulu_admin.loading')}</div>
                </div>
            );
        }

        if (this.subAppointments.length === 0) {
            return (
                <div className={styles.empty}>
                    <div className={styles.emptyIcon}>📋</div>
                    <div>{translate('sulu_appointment.sub_appointment.no_sub_appointments')}</div>
                </div>
            );
        }

        return this.subAppointments.map((sub, index) => this.renderSubCard(sub, index));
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

        const startTime = appointmentStart
            ? new Date(appointmentStart).toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'})
            : '';
        const endTime = appointmentEnd
            ? new Date(appointmentEnd).toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'})
            : '';

        const progressComplete = this.progress === 100;
        const subCount = this.subAppointments.length;
        const completedCount = this.subAppointments.filter(s => s.status === 'completed').length;

        const drawer = (
            <React.Fragment>
                <div
                    className={styles.backdrop + (open ? ' ' + styles.backdropVisible : '')}
                    onClick={onClose}
                />
                <div className={styles.drawer + (open ? ' ' + styles.drawerOpen : '')}>
                    {/* Header */}
                    <div className={styles.header}>
                        <div className={styles.headerTop}>
                            <div className={styles.headerInfo}>
                                <div className={styles.headerTitle}>
                                    {appointmentTitle || translate('sulu_appointment.appointment')}
                                </div>
                                <div className={styles.headerMeta}>
                                    {appointmentStatus && (
                                        <span className={styles.headerStatus}>
                                            <span
                                                className={styles.statusDot}
                                                style={{backgroundColor: statusColor || '#999'}}
                                            />
                                            {translate('sulu_appointment.status.' + appointmentStatus)}
                                        </span>
                                    )}
                                    {startTime && (
                                        <span className={styles.headerTime}>
                                            🕒 {startTime}{endTime ? ` – ${endTime}` : ''}
                                        </span>
                                    )}
                                </div>
                            </div>
                            <button
                                className={styles.closeButton}
                                onClick={onClose}
                                title={translate('sulu_admin.close')}
                                type="button"
                            >
                                <Icon name="su-times" />
                            </button>
                        </div>
                    </div>

                    {/* Progress */}
                    {subCount > 0 && (
                        <div className={styles.progressSection}>
                            <div className={styles.progressHeader}>
                                <span className={styles.progressLabel}>
                                    {translate('sulu_appointment.sub_appointment.progress')}
                                </span>
                                <span className={styles.progressText}>
                                    {completedCount}/{subCount} ({this.progress}%)
                                </span>
                            </div>
                            <div className={styles.progressBar}>
                                <div
                                    className={
                                        styles.progressFill
                                        + (progressComplete ? ' ' + styles.progressComplete : '')
                                    }
                                    style={{width: `${this.progress}%`}}
                                />
                            </div>
                        </div>
                    )}

                    {/* Toolbar */}
                    <div className={styles.toolbar}>
                        <span className={styles.toolbarTitle}>
                            {translate('sulu_appointment.sub_appointments')}
                            {subCount > 0 && ` (${subCount})`}
                        </span>
                        <button
                            className={styles.actionButton}
                            onClick={this.handleAddClick}
                            type="button"
                        >
                            <Icon name="su-plus" />
                            <span>{translate('sulu_appointment.sub_appointment.add')}</span>
                        </button>
                    </div>

                    {/* Scrollable list */}
                    <div className={styles.subList} onClick={this.closeStatusMenu}>
                        {this.renderContent()}
                    </div>
                </div>
            </React.Fragment>
        );

        return ReactDOM.createPortal(drawer, document.body);
    }
}

export default SubAppointmentDrawer;