
// Clase Base: Usuario
class Usuario {
    #id;
    #nombre;
    #email;

    constructor(id, nombre, email) {
        this.id = id;       // Usa el setter
        this.nombre = nombre;
        this.email = email;
    }

    // Getters y Setters con validación
    get id() { return this.#id; }
    set id(value) {
        if (!Number.isInteger(value) || value < 0) {
            throw new Error("El ID de usuario debe ser un entero positivo.");
        }
        this.#id = value;
    }

    get nombre() { return this.#nombre; }
    set nombre(value) {
        if (!value || value.trim().length === 0) {
            throw new Error("El nombre no puede estar vacío.");
        }
        this.#nombre = value;
    }

    get email() { return this.#email; }
    set email(value) {
        if (!value.includes('@')) {
            throw new Error("El email debe ser válido.");
        }
        this.#email = value;
    }

    // Método polimórfico
    mostrarInfo() {
        return `Usuario: ${this.#nombre} (${this.#email})`;
    }
}

// Clase ZonaGeografica
class ZonaGeografica {
    #id;
    #nombre;
    #guiaAsignado = null; // Asociación con Guia

    constructor(id, nombre) {
        this.id = id;
        this.nombre = nombre;
    }

    get id() { return this.#id; }
    set id(value) {
        if (!Number.isInteger(value) || value <= 0) throw new Error("ID de zona inválido.");
        this.#id = value;
    }

    get nombre() { return this.#nombre; }
    set nombre(value) {
        if (!value) throw new Error("Nombre de zona requerido.");
        this.#nombre = value;
    }

    // Gestión de la asociación con Guia
    asignarGuia(guia) {
        if (!(guia instanceof Guia)) {
            throw new Error("El objeto asignado debe ser una instancia de Guia.");
        }
        this.#guiaAsignado = guia;
        // Establecer la relación inversa si no está ya establecida
        if (guia.zona !== this) {
            guia.asignarZona(this);
        }
    }

    obtenerGuia() {
        return this.#guiaAsignado;
    }
}

// Subclase: Guia (Hereda de Usuario)
class Guia extends Usuario {
    #zonaAsignada = null; // Asociación con ZonaGeografica

    constructor(id, nombre, email) {
        super(id, nombre, email);
    }

    // Asociación: Un guía tiene una zona asignada
    asignarZona(zona) {
        if (!(zona instanceof ZonaGeografica)) {
            throw new Error("El objeto debe ser una instancia de ZonaGeografica.");
        }
        this.#zonaAsignada = zona;
        // Integridad referencial inversa
        if (zona.obtenerGuia() !== this) {
            zona.asignarGuia(this);
        }
    }

    get zona() { return this.#zonaAsignada; }

    mostrarInfo() {
        const zonaInfo = this.#zonaAsignada ? this.#zonaAsignada.nombre : "Sin zona asignada";
        return `[GUÍA] ${this.nombre} - Zona: ${zonaInfo}`;
    }
}

// Subclase: Turista (Hereda de Usuario)
class Turista extends Usuario {
    #puntosVisitados = []; // Lista de Puntos de Interés

    constructor(id, nombre, email) {
        super(id, nombre, email);
    }

    visitarPunto(punto) {
        if (!(punto instanceof PuntoInteres)) {
            throw new Error("Debe ser un Punto de Interés válido.");
        }
        if (!this.#puntosVisitados.includes(punto)) {
            this.#puntosVisitados.push(punto);
            console.log(`${this.nombre} ha visitado: ${punto.nombre}`);
        }
    }

    mostrarInfo() {
        return `[TURISTA] ${this.nombre} - Puntos visitados: ${this.#puntosVisitados.length}`;
    }
}

// Clase PuntoInteres (Redefinición para el modelo académico)
class PuntoInteres {
    #id;
    #nombre;
    #zona; // Pertenece a una zona

    constructor(id, nombre, zona) {
        this.id = id;
        this.nombre = nombre;
        this.zona = zona; // Setter valida
    }

    get id() { return this.#id; }
    set id(value) {
        if (value <= 0) throw new Error("ID inválido");
        this.#id = value;
    }

    get nombre() { return this.#nombre; }
    set nombre(value) { this.#nombre = value; }

    get zona() { return this.#zona; }
    set zona(value) {
        if (!(value instanceof ZonaGeografica)) {
            throw new Error("El punto debe pertenecer a una Zona Geográfica válida.");
        }
        this.#zona = value;
    }
}
