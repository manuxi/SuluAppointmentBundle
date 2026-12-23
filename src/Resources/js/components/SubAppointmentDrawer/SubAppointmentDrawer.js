// @flow
import React from 'react';
import { action, observable } from 'mobx';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import Requester from 'sulu-admin-bundle/services/Requester';
import ResourceStore from 'sulu-admin-bundle/stores/ResourceStore';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { resourceFormStoreFactory } from 'sulu-admin-bundle/containers/Form';
import FormOverlay from 'sulu-admin-bundle/containers/FormOverlay';
import Loader from 'sulu-admin-bundle/components/Loader';
import styles from './subAppointmentDrawer.scss';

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
    typeColor: ?string,
    typeName: ?string,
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
                                    onStatusChange ?: () => void,
|};

/**
 * Strip timezone from ISO/DATE_ATOM string to match datetime field format.
 * "2026-02-22T08:00:00+01:00" -> "2026-02-22T08:00:00"
 */
function formatForField(isoString: ?string): ?string {
    if (!isoString) return null;
    return isoString.substring(0, 19);
}

/**
 * Add minutes to a 'YYYY-MM-DDTHH:mm:ss' string via pure string math.
 */
function addMinutesToFieldValue(fieldValue: string, minutes: number): string {
    const [datePart, timePart] = fieldValue.split('T');
    const [h, m, s] = timePart.split(':').map(Number);
    const total = h * 60 + m + minutes;
    const newH = Math.floor(total / 60) % 24;
    const newM = total % 60;
    const pad = (n) => String(n).padStart(2, '0');
    return datePart + 'T' + pad(newH) + ':' + pad(newM) + ':' + pad(s || 0);
}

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
    @observable defaultResourceId: ?number = null;
    @observable parentResourceId: ?number = null;
    @observable statusColors: { [string]: string } = {};

    componentDidMount() {
        document.addEventListener('keydown', this.handleEscape);
        document.addEventListener('click', this.handleDocumentClick);
        if (this.props.open && this.props.appointmentId) {
            this.loadSubAppointments();
        }
    }

    componentWillUnmount() {
        document.removeEventListener('keydown', this.handleEscape);
        document.removeEventListener('click', this.handleDocumentClick);
        this.destroyFormStore();
    }

    componentDidUpdate(prevProps: Props) {
        if (this.props.open && !prevProps.open && this.props.appointmentId) {
            this.loadSubAppointments();
        } else if (this.props.open && prevProps.open && this.props.appointmentId !== prevProps.appointmentId) {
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
            } else if (this.openStatusMenuId) {
                this.closeStatusMenu();
            } else if (this.props.open) {
                this.props.onClose();
            }
        }
    };

    handleDocumentClick = () => {
        if (this.openStatusMenuId) {
            this.closeStatusMenu();
        }
    };

    @action resetState() {
        this.openStatusMenuId = null;
        this.dragIndex = null;
        this.dragOverIndex = null;
        this.destroyFormStore();
    }

    @action loadSubAppointments() {
        const { appointmentId } = this.props;
        if (!appointmentId) return;

        this.loading = true;
        Requester.get(`/admin/api/sub-appointments?appointmentId=${appointmentId}`)
            .then(action((response) => {
                this.subAppointments = response._embedded?.sub_appointments || [];
                this.progress = response.progress || 0;
                this.defaultResourceId = response.defaultResource || null;
                this.parentResourceId = response.parentResource || null;
                this.statusColors = response.statusColors || {};
                this.loading = false;
            }))
            .catch(action(() => {
                this.subAppointments = [];
                this.loading = false;
            }));
    }

    /* Embedded FormOverlay */

    @action openFormOverlay = (subId: ?number) => {
        const { appointmentId, appointmentStart } = this.props;
        if (!appointmentId) return;

        this.destroyFormStore();

        const options = { appointmentId };

        this.resourceStore = new ResourceStore(RESOURCE_KEY, subId || undefined, {}, options);

        if (!subId) {
            const lastSub = this.subAppointments.length > 0
                ? this.subAppointments[this.subAppointments.length - 1]
                : null;

            const rawStart = lastSub?.end || appointmentStart || null;
            const nextStart = formatForField(rawStart);

            if (nextStart) {
                const nextEnd = addMinutesToFieldValue(nextStart, 15);
                this.resourceStore.set('start', nextStart);
                this.resourceStore.set('end', nextEnd);
            }

            const resourceDefault = this.parentResourceId || this.defaultResourceId;
            if (resourceDefault) {
                this.resourceStore.set('resource', resourceDefault);
            }
        }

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

    /* Status change */

    @action handleStatusChange = (subId: number, newStatus: string) => {
        this.openStatusMenuId = null;
        const previous = this.subAppointments.find((s) => s.id === subId);

        return Requester.patch(
            `/admin/api/sub-appointments/${subId}/status`,
            {status: newStatus}
        ).then(action((updatedSub) => {
            this.replaceSubAppointment(subId, updatedSub);
            this.recalcProgress();

            if (this.props.onStatusChange) {
                this.props.onStatusChange();
            }
        }), (error) => {
            // Rejected (e.g. 409 collision): keep the old status and say why.
            this.restoreSubAppointment(subId, previous);

            return this.readErrorMessage(error).then((text) => {
                snackbarStore.add({type: 'error', text}, 5000);
            });
        });
    };

    @action replaceSubAppointment(subId: number, sub: SubAppointmentData) {
        const idx = this.subAppointments.findIndex((s) => s.id === subId);
        if (idx !== -1) {
            this.subAppointments[idx] = sub;
        }
    }

    @action restoreSubAppointment(subId: number, previous: ?SubAppointmentData) {
        if (previous) {
            this.replaceSubAppointment(subId, previous);
        }
    }

    /**
     * The bundle's API errors carry a translated "detail" (ApiExceptionSubscriber).
     */
    readErrorMessage(error: ?{+json?: () => Promise<?{detail?: string, message?: string}>}): Promise<string> {
        const fallback = translate('sulu_appointment.errors.status_change_failed');

        if (!error || typeof error.json !== 'function') {
            return Promise.resolve(fallback);
        }

        return error.json()
            .then((data) => (data && (data.detail || data.message)) || fallback)
            .catch(() => fallback);
    }

    @action toggleStatusMenu = (subId: number, e: SyntheticEvent<>) => {
        e.stopPropagation();
        e.nativeEvent.stopImmediatePropagation();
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

    /* Drag and drop */

    @action handleDragStart = (index: number) => {
        this.dragIndex = index;
    };

    @action handleDragOver = (index: number, e: SyntheticDragEvent<>) => {
        e.preventDefault();
        this.dragOverIndex = index;
    };

    @action handleDrop = (index: number) => {
        const { appointmentId } = this.props;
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
            { ids, appointmentId }
        );
    };

    @action handleDragEnd = () => {
        this.dragIndex = null;
        this.dragOverIndex = null;
    };

    /* Helpers */

    getColorForStatus(statusKey: string): string {
        return this.statusColors[statusKey] || '#999';
    }

    formatTime(start: ?string, end: ?string): string {
        const parts = [];
        if (start) parts.push(start);
        if (end) parts.push(end);
        return parts.join(' \u2013 ');
    }

    /* Render helpers */

    renderStatusBadge(sub: SubAppointmentData) {
        const color = this.getColorForStatus(sub.status);
        const label = sub.typeName || translate('sulu_appointment.sub_status.' + sub.status);

        return (
            <div className={styles.statusBadgeWrap}>
                <button
                    className={styles.statusBadge}
                    onClick={(e) => this.toggleStatusMenu(sub.id, e)}
                    title={label}
                >
                    <span className={styles.statusBadgeDot} style={{ backgroundColor: color }} />
                    <span className={styles.statusBadgeText}>{label}</span>
                </button>
                {this.openStatusMenuId === sub.id && this.renderStatusMenu(sub)}
            </div>
        );
    }

    renderStatusMenu(sub: SubAppointmentData) {
        const statuses = ['scheduled', 'waiting', 'in_treatment', 'paused', 'completed', 'cancelled'];

        return (
            <div className={styles.statusMenu}>
                {statuses.map((key) => {
                    const isActive = sub.status === key;
                    const itemClasses = [styles.statusMenuItem];
                    if (isActive) itemClasses.push(styles.statusMenuActive);

                    return (
                        <button
                            key={key}
                            className={itemClasses.join(' ')}
                            onClick={(e) => {
                                e.stopPropagation();
                                this.handleStatusChange(sub.id, key);
                            }}
                        >
                            <span
                                className={styles.statusMenuDot}
                                style={{ backgroundColor: this.getColorForStatus(key) }}
                            />
                            <span>{translate('sulu_appointment.sub_status.' + key)}</span>
                        </button>
                    );
                })}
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
            <React.Fragment key={sub.id}>
                <div
                    className={cardClasses.join(' ')}
                    draggable
                    onClick={() => this.handleCardClick(sub)}
                    onDragEnd={this.handleDragEnd}
                    onDragOver={(e) => this.handleDragOver(index, e)}
                    onDragStart={() => this.handleDragStart(index)}
                    onDrop={() => this.handleDrop(index)}
                >
                    <div className={styles.dragHandle} title="Drag to reorder">{'\u2807'}</div>
                    <div className={styles.orderNumber}>{index + 1}</div>
                    {this.renderStatusBadge(sub)}
                    <div className={styles.resourceDisplay}>
                        {sub.resourceIcon && (
                            <span
                                className={styles.resourceIcon}
                                style={{ color: sub.resourceColor || '#666' }}
                            >
                                {sub.resourceIcon}
                            </span>
                        )}
                        <span className={styles.resourceName}>
                            {sub.resourceName || '\u2013'}
                        </span>
                    </div>
                    <span className={styles.timeRange}>
                        {this.formatTime(sub.startTime, sub.endTime)}
                    </span>
                    <button
                        className={styles.editButton}
                        onClick={(e) => {
                            e.stopPropagation();
                            this.openFormOverlay(sub.id);
                        }}
                        title={translate('sulu_admin.edit')}
                    >
                        {'\u270E'}
                    </button>
                </div>
                {sub.notes && (
                    <div className={styles.cardNotes}>{sub.notes}</div>
                )}
            </React.Fragment>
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

        const progressColor = this.progress >= 100 ? '#6ac86b' : '#52b6ca';

        // Find Drawer.Header
        let DrawerHeader = null;
        if (window.suluAdminExtras && window.suluAdminExtras.Drawer && window.suluAdminExtras.Drawer.Header) {
            DrawerHeader = window.suluAdminExtras.Drawer.Header;
        }

        const handleCloseClick = () => {
            if (!this.editOverlayOpen) {
                onClose();
            }
        };

        const headerInnerContent = (
            <div className={styles.headerContent}>
                <div className={styles.headerTitle}>
                    {appointmentTitle || translate('sulu_appointment.sub_appointments')}
                </div>
                <div className={styles.headerMeta}>
                    {appointmentStatus && (
                        <span className={styles.headerStatus}>
                            <span
                                className={styles.statusDot}
                                style={{ backgroundColor: statusColor || '#52b6ca' }}
                            />
                            {translate('sulu_appointment.status.' + appointmentStatus)}
                        </span>
                    )}
                    {appointmentStart && (
                        <span className={styles.headerTime}>
                            {new Date(appointmentStart).toLocaleDateString('de', { day: '2-digit', month: '2-digit', year: 'numeric' })}
                            {', '}
                            {new Date(appointmentStart).toLocaleTimeString('de', { hour: '2-digit', minute: '2-digit' })}
                            {appointmentEnd && (
                                <span>
                                    {' \u2013 '}
                                    {new Date(appointmentEnd).toLocaleTimeString('de', { hour: '2-digit', minute: '2-digit' })}
                                </span>
                            )}
                        </span>
                    )}
                </div>
            </div>
        );

        return (
            <>
                <div style={{ flex: 1, display: 'flex', flexDirection: 'column', overflow: 'hidden' }}>
                    {/* Header */}
                    {DrawerHeader ? (
                        <DrawerHeader onClose={handleCloseClick}>
                            {headerInnerContent}
                        </DrawerHeader>
                    ) : (
                        <div className={styles.header}>
                            {headerInnerContent}
                            <button className={styles.closeButton} onClick={handleCloseClick}>{'\u00D7'}</button>
                        </div>
                    )}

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
                                <Loader />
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
                                : translate('sulu_appointment.quick_add_sub_title')
                        }
                    />
                )}
            </>
        );
    }
}

export default SubAppointmentDrawer;
