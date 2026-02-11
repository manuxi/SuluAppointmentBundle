import React from 'react';
import ReactDOM from 'react-dom';
import { observer } from 'mobx-react';
import Icon from 'sulu-admin-bundle/components/Icon';
import dropdownOverlayStyles from './dropdownOverlay.scss';

@observer
class DropdownOverlay extends React.Component {
    componentDidMount() {
        document.addEventListener('mousedown', this.handleClickOutside);
        document.addEventListener('keydown', this.handleEscape);
    }

    componentWillUnmount() {
        document.removeEventListener('mousedown', this.handleClickOutside);
        document.removeEventListener('keydown', this.handleEscape);
    }

    handleClickOutside = (e) => {
        const dropdown = document.getElementById('composite-dropdown-portal');
        if (dropdown && !dropdown.contains(e.target)) {
            this.props.onClose();
        }
    };

    handleEscape = (e) => {
        if (e.key === 'Escape') {
            this.props.onClose();
        }
    };

    render() {
        const { items, onClose } = this.props;

        // Search Action-Button by strict class name
        let button = document.querySelector('.bulk-actions-dropdown-trigger');

        // Fallback: Try to find button containing the specific icon and text pattern if class lookup failed
        if (!button) {
            const icons = document.querySelectorAll('.su-cog');
            for (const icon of icons) {
                const btn = icon.closest('button');
                if (btn && (btn.textContent.includes('Editieren') || btn.textContent.includes('Actions') || btn.textContent.includes('Aktionen'))) {
                    button = btn;
                    break;
                }
            }
        }

        let buttonRect = null;

        if (button) {
            buttonRect = button.getBoundingClientRect();
        } else {
            console.warn('[DropdownOverlay] Trigger button not found! Fallback to default position.');
        }

        if (!buttonRect) {
            // Fallback if not found (should not happen if class is added correctly)
            buttonRect = {
                bottom: 60,
                left: window.innerWidth - 250,
            };
        }

        const top = buttonRect.bottom;
        const left = buttonRect.left;

        return ReactDOM.createPortal(
            <div
                id="composite-dropdown-portal"
                className={dropdownOverlayStyles.container}
                style={{
                    top: `${top}px`,
                    left: `${left}px`,
                }}
            >
                {items.map((item, idx) => (
                    <button
                        key={idx}
                        type="button"
                        className={dropdownOverlayStyles.item}
                        onClick={() => {
                            if (!item.disabled && item.onClick) {
                                item.onClick();
                                onClose();
                            }
                        }}
                        disabled={item.disabled}
                    >
                        {item.icon && <Icon name={item.icon} />}
                        <span>{item.label}</span>
                    </button>
                ))}
            </div>,
            document.body
        );
    }
}

export default DropdownOverlay;
