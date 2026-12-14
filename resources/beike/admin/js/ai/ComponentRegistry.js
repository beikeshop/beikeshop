import { TextComponent } from './components/text-component';
import { ImageComponent } from './components/image-component';
import { CardComponent } from './components/card-component';
import { TableComponent } from './components/table-component';
import { ConfirmationComponent } from './components/confirmation-component';
import { ListComponent } from './components/list-component';

class ComponentRegistry {
    constructor() {
        this.components = new Map();
        this.registerDefaultComponents();
    }

    registerDefaultComponents() {
        this.register('text', TextComponent);
        this.register('image', ImageComponent);
        this.register('card', CardComponent);
        this.register('table', TableComponent);
        this.register('confirmation', ConfirmationComponent);
        this.register('list', ListComponent);
    }

    register(type, component) {
        const isClassComponent = typeof component === 'function';
        const hasRender = isClassComponent
            ? typeof component.prototype?.render === 'function'
            : typeof component?.render === 'function';

        if (!component || !hasRender) {
            throw new Error(`Component must have a render method: ${type}`);
        }
        this.components.set(type, component);
    }

    get(type) {
        const component = this.components.get(type);
        if (!component) {
            console.warn(`Unknown message type: ${type}, using TextComponent`);
            return this.components.get('text');
        }
        return component;
    }

    has(type) {
        return this.components.has(type);
    }
}

export { ComponentRegistry };
