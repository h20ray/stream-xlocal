import {
    Music,
    MessageSquare,
    Send,
    Globe,
    Link as LinkIcon,
} from '@lucide/vue';
import type { Component } from 'vue';

export function getSocialIcon(iconName: string): Component {
    switch (iconName) {
        case 'music':
            return Music;
        case 'message-square':
            return MessageSquare;
        case 'send':
            return Send;
        case 'globe':
            return Globe;
        default:
            return LinkIcon;
    }
}
