class LegacyMessageAdapter {
    adapt(legacyMessage) {
        if (legacyMessage.tool_meta) {
            return this.adaptToolMeta(legacyMessage);
        }

        if (legacyMessage.blocks) {
            return this.adaptBlocks(legacyMessage);
        }

        if (legacyMessage.type && legacyMessage.content) {
            return this.adaptMessageContent(legacyMessage);
        }

        return {
            type: 'text',
            data: { message: JSON.stringify(legacyMessage) },
            meta: {},
        };
    }

    adaptToolMeta(msg) {
        const meta = msg.tool_meta;
        const type = this.mapLegacyType(meta.type || 'text');

        return {
            type: type,
            data: { ...meta.data, message: meta.message },
            meta: { legacy: 'tool_meta' },
        };
    }

    adaptBlocks(msg) {
        return {
            type: 'card',
            data: { message: '渲染结果' },
            meta: { legacy: 'blocks' },
        };
    }

    adaptMessageContent(msg) {
        const type = this.mapLegacyType(msg.type);

        return {
            type: type,
            data: typeof msg.content === 'object' ? msg.content : { message: msg.content },
            meta: { ...msg.meta, legacy: 'message_content' },
        };
    }

    mapLegacyType(legacyType) {
        const map = {
            'richtext': 'card',
            'markdown': 'text',
            'artifact': 'card',
            'approval': 'confirmation',
        };
        return map[legacyType] || legacyType;
    }
}

export { LegacyMessageAdapter };
