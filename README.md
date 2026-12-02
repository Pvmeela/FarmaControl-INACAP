<div align="center">

# FarmaControl

### Sistema Web Integrado de Gestión para Farmacia Privada y Asistencial (CESFAM)

**Proyecto Integrado · Analista Programador · INACAP 2026**

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![Vue.js](https://img.shields.io/badge/Vue.js-35495E?style=for-the-badge&logo=vuedotjs&logoColor=4FC08D)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-2496ED?style=for-the-badge&logo=docker&logoColor=white)
![AWS](https://img.shields.io/badge/AWS-232F3E?style=for-the-badge&logo=amazonwebservices&logoColor=white)

![Estado](https://img.shields.io/badge/Estado-En_desarrollo_y_validación-blue)
![HTTPS](https://img.shields.io/badge/HTTPS-Habilitado-success)
![Uso](https://img.shields.io/badge/Uso-Exclusivamente_académico-red)

### [Acceder a FarmaControl](https://farmacontrol-inacap.duckdns.org/)

</div>

---

## Tabla de contenidos

- [Descripción del proyecto](#descripción-del-proyecto)
- [Problemática y justificación](#problemática-y-justificación)
- [Objetivos](#objetivos)
- [Entornos del sistema](#entornos-del-sistema)
- [Funcionalidades implementadas](#funcionalidades-implementadas)
- [Roles y permisos](#roles-y-permisos)
- [Arquitectura del software](#arquitectura-del-software)
- [Tecnologías utilizadas](#tecnologías-utilizadas)
- [Base de datos](#base-de-datos)
- [Infraestructura y despliegue](#infraestructura-y-despliegue)
- [Seguridad de la información](#seguridad-de-la-información)
- [Instalación local](#instalación-local)
- [Pruebas y verificaciones](#pruebas-y-verificaciones)
- [Estado del proyecto](#estado-del-proyecto)
- [Metodología de desarrollo](#metodología-de-desarrollo)
- [Contexto académico](#contexto-académico)

---

## Descripción del proyecto

**FarmaControl** es una plataforma web desarrollada como parte de la asignatura Proyecto Integrado de la carrera Analista Programador de INACAP.

El sistema permite representar y gestionar procesos farmacéuticos mediante una plataforma centralizada que integra el control de medicamentos, inventarios, lotes, vencimientos, recetas, ventas, dispensaciones y administración de usuarios.

La solución contempla dos entornos de trabajo diferenciados:

- Farmacia privada.
- Farmacia asistencial (CESFAM).

El proyecto surge a partir del levantamiento de necesidades realizado con representantes del área farmacéutica, considerando los requerimientos académicos y operativos documentados durante el desarrollo del Proyecto Integrado.

FarmaControl busca contribuir al aprendizaje práctico mediante la simulación de procesos farmacéuticos en un entorno digital controlado.

> [!IMPORTANT]
> FarmaControl es un software desarrollado exclusivamente con fines académicos para INACAP. No corresponde a un sistema farmacéutico certificado ni está autorizado para realizar operaciones comerciales, clínicas o sanitarias reales.

---

## Problemática y justificación

La administración de medicamentos requiere mantener información organizada, actualizada y trazable durante los procesos de almacenamiento, distribución, venta y dispensación.

Una gestión inadecuada puede generar dificultades como:

- Diferencias entre el inventario físico y el registrado.
- Quiebres de stock.
- Pérdidas asociadas al vencimiento de medicamentos.
- Dificultades para controlar lotes y movimientos.
- Falta de trazabilidad en ventas y dispensaciones.
- Errores en el registro de recetas.
- Acceso a información por usuarios no autorizados.
- Dificultades para representar procesos farmacéuticos en actividades académicas.

FarmaControl propone una solución web integrada que permite centralizar estos procesos, diferenciar los entornos farmacéuticos y facilitar el seguimiento de las operaciones realizadas.

---

## Objetivos

### Objetivo general

Desarrollar un sistema web integrado de gestión farmacéutica que permita simular y administrar procesos de farmacia privada y asistencial, incorporando funcionalidades de inventario, trazabilidad, control de medicamentos, recetas, ventas, dispensaciones y seguridad de acceso.

### Objetivos específicos

- Centralizar la información de medicamentos y usuarios.
- Gestionar existencias mediante lotes y ubicaciones.
- Controlar fechas de vencimiento y niveles de stock.
- Aplicar el criterio FEFO en las salidas de medicamentos.
- Registrar movimientos y transferencias internas de inventario.
- Representar procesos de venta en farmacia privada.
- Representar procesos de dispensación en farmacia asistencial.
- Gestionar pacientes, recetas y programas de salud simulados.
- Incorporar mecanismos de autenticación y autorización.
- Implementar una infraestructura web accesible mediante HTTPS.
- Mantener respaldos de la información y del entorno de configuración.
- Proporcionar una herramienta de apoyo para actividades académicas.

---

## Entornos del sistema

FarmaControl incorpora dos entornos diferenciados dentro de una misma plataforma.

### Farmacia privada

Orientada a la simulación de procesos comerciales relacionados con medicamentos.

Incluye:

- Catálogo de medicamentos.
- Gestión de lotes.
- Control de inventario.
- Inventario por ubicaciones.
- Transferencias internas.
- Registro de ventas.
- Validación de recetas cuando corresponde.
- Emisión de comprobantes simulados.
- Consulta y descarga de documentos PDF.
- Alertas e indicadores de inventario.

### Farmacia asistencial (CESFAM)

Orientada a la simulación de procesos de atención y entrega de medicamentos en establecimientos de salud primaria.

Incluye:

- Registro y administración de pacientes ficticios.
- Registro de antecedentes de alergias.
- Gestión de recetas.
- Control de saldo de recetas.
- Dispensación de medicamentos.
- Registro de personas autorizadas para retirar medicamentos.
- Programas de salud.
- Canastas de medicamentos.
- Gestión de inventario asistencial.
- Transferencias internas.
- Trazabilidad de entregas.
- Generación de comprobantes de dispensación.

### Diferenciación de procesos

| Característica | Farmacia privada | Farmacia asistencial |
|---|---|---|
| Catálogo de medicamentos | Sí | Sí |
| Gestión de lotes | Sí | Sí |
| Inventario por ubicaciones | Sí | Sí |
| Transferencias internas | Sí | Sí |
| Gestión de recetas | Sí | Sí |
| Ventas comerciales simuladas | Sí | No |
| Comprobantes de venta | Sí | No |
| Registro de pacientes | No como módulo independiente | Sí |
| Dispensación asistencial | No | Sí |
| Programas de salud | No | Sí |
| Canastas de medicamentos | No | Sí |
| Control de stock y vencimientos | Sí | Sí |

La disponibilidad de los módulos depende del entorno seleccionado y de los permisos del usuario autenticado.

---

## Funcionalidades implementadas

### 1. Autenticación y control de acceso

- Inicio de sesión mediante credenciales.
- Validación de usuarios registrados.
- Cierre de sesión.
- Protección de rutas mediante middleware.
- Restricción de acceso según roles.
- Verificación del estado activo del usuario.
- Limitación de intentos de inicio de sesión.
- Selección del entorno farmacéutico.
- Administración de sesiones.

### 2. Panel principal

El dashboard permite acceder a los módulos disponibles y visualizar información relevante del sistema.

Contempla:

- Indicadores generales.
- Resumen de medicamentos.
- Información de inventario.
- Alertas de stock.
- Indicadores de vencimiento.
- Accesos a los módulos habilitados.
- Identificación del entorno seleccionado.
- Información del usuario autenticado.

### 3. Gestión de medicamentos

- Registro de medicamentos.
- Consulta de medicamentos almacenados.
- Edición de información.
- Activación y desactivación de registros.
- Validación de campos obligatorios.
- Control de códigos únicos.
- Configuración de stock mínimo.
- Registro de precios de venta.
- Identificación de medicamentos sujetos a control farmacéutico.

Los registros consideran información como:

- Nombre.
- Principio activo.
- Concentración.
- Forma farmacéutica.
- Presentación.
- Código.
- Stock mínimo.
- Precio de venta.
- Estado del medicamento.

### 4. Gestión de lotes y vencimientos

- Registro de lotes de medicamentos.
- Asociación de lotes con medicamentos.
- Registro de fechas de recepción.
- Registro de fechas de vencimiento.
- Control de cantidades iniciales.
- Control de cantidades disponibles.
- Identificación del entorno correspondiente.
- Validación de existencias disponibles.

### 5. Gestión de inventario

El inventario permite registrar y controlar las entradas y salidas de medicamentos.

Incluye:

- Registro de movimientos.
- Identificación del medicamento y lote.
- Cantidad de entrada o salida.
- Stock anterior y posterior.
- Motivo del movimiento.
- Usuario responsable.
- Fecha de registro.
- Ubicación asociada.

### 6. Inventario por ubicaciones

Se implementó una estructura de inventario que permite distribuir las existencias de medicamentos en distintas ubicaciones físicas simuladas.

| Código | Ubicación | Entorno |
|---|---|---|
| PRI-BOD-001 | Bodega | Farmacia privada |
| PRI-VIT-001 | Vitrina | Farmacia privada |
| CES-BOD-001 | Bodega asistencial | CESFAM |
| CES-DIS-001 | Área de dispensación | CESFAM |

El sistema permite controlar las cantidades disponibles por lote y ubicación, manteniendo la relación entre las existencias totales y su distribución interna.

### 7. Transferencias internas

- Selección del lote.
- Selección de ubicación de origen.
- Selección de ubicación de destino.
- Registro de cantidad a transferir.
- Validación de stock disponible.
- Validación de ubicaciones pertenecientes al mismo entorno.
- Registro del motivo.
- Identificación del usuario responsable.
- Historial de transferencias.

Las transferencias modifican la distribución de las existencias sin alterar la cantidad total del lote.

### 8. Aplicación del criterio FEFO

FarmaControl incorpora el criterio **First Expired, First Out**, que prioriza la salida de los medicamentos con fecha de vencimiento más próxima.

Durante las operaciones de salida se consideran:

- Medicamentos activos.
- Lotes disponibles.
- Fechas de vencimiento.
- Stock por ubicación.
- Cantidad solicitada.
- Entorno farmacéutico.

Las operaciones de inventario utilizan transacciones de base de datos y mecanismos de bloqueo de registros para reducir inconsistencias durante operaciones concurrentes.

### 9. Gestión de pacientes

El módulo asistencial permite administrar pacientes ficticios mediante:

- Registro de pacientes.
- Consulta y búsqueda.
- Edición de información.
- Identificación mediante código de paciente.
- Registro de RUT ficticio.
- Registro de fecha de nacimiento.
- Registro de antecedentes de alergias.
- Activación y desactivación.

Los datos utilizados deben corresponder exclusivamente a registros ficticios de simulación académica.

### 10. Gestión de recetas

- Registro de recetas simuladas.
- Asociación de medicamentos.
- Registro de cantidades prescritas.
- Control de cantidades entregadas.
- Consulta de recetas.
- Control de saldo disponible.
- Generación de documentos PDF.
- Validaciones relacionadas con medicamentos controlados.

### 11. Gestión de ventas

Disponible en el entorno de farmacia privada.

Permite:

- Registrar ventas simuladas.
- Seleccionar medicamentos.
- Registrar cantidades.
- Calcular importes.
- Validar disponibilidad de stock.
- Asociar recetas cuando corresponde.
- Descontar existencias del inventario.
- Consultar el historial de ventas.
- Generar comprobantes.
- Visualizar y descargar documentos PDF.

Los comprobantes generados son documentos académicos y no tienen validez tributaria.

### 12. Gestión de dispensaciones

Disponible en el entorno de farmacia asistencial.

Permite:

- Registrar entregas de medicamentos.
- Asociar pacientes.
- Asociar recetas.
- Validar cantidades disponibles.
- Controlar saldos de recetas.
- Registrar información de retirantes.
- Consultar antecedentes de alergias.
- Descontar existencias del inventario asistencial.
- Registrar el historial de dispensaciones.
- Generar comprobantes en formato PDF.

### 13. Programas de salud y canastas

- Registro y administración de programas de salud.
- Asociación de pacientes a programas.
- Asociación de medicamentos a programas.
- Gestión de canastas de medicamentos.
- Integración con procesos de dispensación asistencial.

### 14. Control farmacéutico

Se incorporaron campos y validaciones para representar procesos asociados a medicamentos sujetos a control farmacéutico.

Esta funcionalidad considera información de medicamentos, recetas y operaciones de entrega dentro del contexto de simulación académica.

No constituye una certificación de cumplimiento sanitario ni reemplaza los procedimientos establecidos por las autoridades competentes.

### 15. Administración de usuarios

- Registro de usuarios.
- Edición de información.
- Asignación de roles.
- Activación y desactivación de cuentas.
- Restricción de operaciones administrativas.
- Control de acceso a funcionalidades.

### 16. Alertas de inventario

El sistema incorpora indicadores relacionados con:

- Medicamentos con stock bajo.
- Medicamentos próximos a vencer.
- Lotes vencidos.
- Disponibilidad de existencias.

Los indicadores forman parte del apoyo a la gestión de inventario y continúan sujetos a validación integral.

### 17. Identificación académica

FarmaControl incorpora una marca de agua visible que identifica el sistema como una plataforma de simulación.

**Uso académico · INACAP**

**Sistema de simulación · Sin validez legal**

Esta identificación permite diferenciar la aplicación de un sistema farmacéutico destinado a operaciones reales.

---

## Roles y permisos

El sistema incorpora control de acceso basado en roles.

| Rol | Responsabilidad principal |
|---|---|
| Administrador | Administración general del sistema y gestión de usuarios. |
| Químico Farmacéutico | Gestión farmacéutica, supervisión de medicamentos y operaciones autorizadas. |
| Técnico en Farmacia | Ejecución de operaciones farmacéuticas habilitadas según sus permisos. |

La autorización se implementa mediante middleware y validaciones en el backend.

La disponibilidad de las operaciones depende del rol asignado y del entorno farmacéutico seleccionado.

Los permisos deben continuar verificándose durante las pruebas integrales del sistema.

---

## Arquitectura del software

FarmaControl utiliza una arquitectura web cliente-servidor basada en Laravel, Vue.js e Inertia.js.

El backend sigue una organización basada en el patrón MVC, complementada con servicios para centralizar reglas de negocio.

```mermaid
flowchart TD
    A[Usuario] --> B[Navegador web]
    B --> C[HTTPS]
    C --> D[Servidor Apache]
    D --> E[Laravel]
    E --> F[Rutas y Middleware]
    F --> G[Controladores]
    G --> H[Servicios de negocio]
    G --> I[Modelos Eloquent]
    H --> I
    I --> J[(MySQL)]
    G --> K[Inertia.js]
    K --> L[Interfaces Vue.js]
    L --> B
```

### Capa de presentación

Responsable de la interacción con los usuarios.

Tecnologías:

- Vue.js.
- Inertia.js.
- HTML.
- CSS.
- Tailwind CSS.
- Vite.

### Capa de aplicación

Responsable de procesar solicitudes, aplicar validaciones y gestionar las operaciones del sistema.

Componentes:

- Laravel.
- Controladores.
- Middleware.
- Servicios de negocio.
- Validaciones de solicitudes.
- Autenticación y autorización.

### Capa de datos

Responsable de almacenar y recuperar la información.

Componentes:

- MySQL.
- Eloquent ORM.
- Migraciones.
- Relaciones entre entidades.
- Restricciones de integridad.
- Transacciones de base de datos.

### Organización del proyecto

```text
FarmaControl-INACAP/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   └── Middleware/
│   ├── Models/
│   └── Services/
├── bootstrap/
├── config/
├── database/
│   ├── migrations/
│   └── seeders/
├── public/
├── resources/
│   ├── css/
│   ├── js/
│   │   ├── Layouts/
│   │   └── Pages/
│   └── views/
├── routes/
├── storage/
├── tests/
├── composer.json
├── package.json
└── README.md
```

### Servicios de negocio

El proyecto incorpora servicios destinados a centralizar operaciones relevantes:

| Servicio | Responsabilidad |
|---|---|
| InventarioService | Entradas, salidas, stock por ubicación y transferencias internas. |
| SaldoRecetaService | Gestión y validación de cantidades disponibles en recetas. |

Esta organización facilita la reutilización de reglas de negocio y reduce la duplicación de lógica entre controladores.

---

## Tecnologías utilizadas

| Tecnología | Función |
|---|---|
| Laravel 13 | Framework principal del backend. |
| PHP | Lenguaje de programación del servidor. |
| Vue.js | Desarrollo de interfaces de usuario. |
| Inertia.js | Integración entre Laravel y Vue.js. |
| JavaScript | Comportamiento dinámico de las interfaces. |
| Tailwind CSS | Apoyo al diseño visual. |
| CSS | Estilos personalizados y diseño adaptable. |
| Vite | Compilación de recursos frontend. |
| MySQL | Base de datos relacional. |
| Eloquent ORM | Gestión de entidades y relaciones. |
| Composer | Administración de dependencias PHP. |
| NPM | Administración de dependencias frontend. |
| Docker | Contenedores de desarrollo. |
| Laravel Sail | Configuración del entorno local. |
| WSL2 | Entorno Linux en Windows. |
| Git | Control de versiones. |
| GitHub | Repositorio y colaboración. |
| Visual Studio Code | Entorno de desarrollo. |
| AWS EC2 | Infraestructura de despliegue. |
| Ubuntu Server | Sistema operativo del servidor. |
| Apache | Servidor web. |
| DuckDNS | Resolución del nombre de dominio. |
| Let's Encrypt | Certificado digital TLS. |
| Certbot | Gestión y renovación del certificado. |
| PuTTY | Administración remota mediante SSH. |

La versión de Laravel identificada durante la verificación del servidor fue 13.44.1.

---

## Base de datos

FarmaControl utiliza MySQL como sistema de gestión de base de datos relacional.

La estructura se administra mediante migraciones de Laravel y modelos Eloquent.

### Entidades principales

| Entidad | Información administrada |
|---|---|
| users | Usuarios del sistema. |
| rols | Roles y perfiles de acceso. |
| medicamentos | Catálogo de medicamentos. |
| lotes | Lotes, cantidades y vencimientos. |
| ubicaciones | Ubicaciones de almacenamiento. |
| stock_ubicaciones | Existencias por lote y ubicación. |
| movimientos_inventario | Historial de entradas y salidas. |
| transferencia_inventarios | Transferencias internas. |
| pacientes | Pacientes ficticios. |
| recetas | Recetas simuladas. |
| detalle_recetas | Medicamentos prescritos. |
| ventas | Operaciones comerciales simuladas. |
| detalle_ventas | Medicamentos asociados a ventas. |
| dispensaciones | Entregas asistenciales. |
| detalle_dispensaciones | Medicamentos dispensados. |
| programa_saluds | Programas de salud. |
| paciente_programa | Asociación entre pacientes y programas. |
| programa_medicamento | Asociación entre programas y medicamentos. |

### Integridad de los datos

La aplicación incorpora mecanismos como:

- Claves primarias.
- Claves foráneas.
- Restricciones de unicidad.
- Validaciones de campos.
- Relaciones entre entidades.
- Transacciones de base de datos.
- Bloqueo de registros en operaciones críticas de inventario.
- Registro de fechas de creación y actualización.

---

## Infraestructura y despliegue

FarmaControl dispone de un entorno desplegado en Amazon Web Services mediante AWS Academy Learner Lab.

### Acceso público

**URL del sistema:**

https://farmacontrol-inacap.duckdns.org/

El acceso se encuentra configurado mediante HTTPS.

### Características de la infraestructura

| Componente | Configuración |
|---|---|
| Proveedor | Amazon Web Services |
| Servicio | Amazon EC2 |
| Región | us-east-1, Norte de Virginia |
| Sistema operativo | Ubuntu Server 24.04 LTS |
| Tipo de instancia | t3.small |
| Procesadores virtuales | 2 vCPU |
| Memoria RAM | 2 GiB |
| Memoria de intercambio | 2 GiB de swap |
| Almacenamiento | Amazon EBS, 20 GiB |
| Servidor web | Apache |
| Base de datos | MySQL |
| Dirección pública | Elastic IP |
| Dominio | farmacontrol-inacap.duckdns.org |
| Certificado digital | Let's Encrypt |
| Protocolo de acceso | HTTPS |
| Administración remota | SSH |

### Arquitectura de despliegue

```mermaid
flowchart TD
    A[Usuarios] --> B[Dominio DuckDNS]
    B --> C[Elastic IP]
    C --> D[Security Group AWS]
    D --> E[Instancia EC2]
    E --> F[Ubuntu Server]
    F --> G[Apache y HTTPS]
    G --> H[Aplicación Laravel]
    H --> I[(MySQL)]
    H --> J[Vue.js e Inertia.js]
    I --> K[Respaldos SQL]
```

### Optimización de infraestructura

Durante el proceso de despliegue se realizaron las siguientes mejoras:

- Configuración de una dirección IP elástica.
- Asociación del dominio con la dirección pública.
- Configuración de Apache.
- Instalación de un certificado TLS.
- Redirección automática de HTTP a HTTPS.
- Configuración de renovación automática del certificado.
- Actualización de la URL de la aplicación.
- Optimización de recursos de la instancia.
- Redimensionamiento de t3.medium a t3.small.
- Configuración de memoria de intercambio.
- Verificación de servicios después del reinicio.
- Generación y descarga de respaldos.

El cambio de tipo de instancia permite reducir aproximadamente un 50 % el costo base de cómputo, sin considerar almacenamiento, transferencia de datos, dirección IP pública u otros cargos adicionales.

La capacidad de la infraestructura continúa sujeta a pruebas de rendimiento y carga.

### Disponibilidad

La disponibilidad del sistema depende del estado de la instancia EC2 y de las condiciones del entorno educativo AWS Academy Learner Lab.

El despliegue actual corresponde a una instancia EC2. No representa una infraestructura de alta disponibilidad.

---

## Seguridad de la información

FarmaControl incorpora mecanismos orientados a proteger el acceso, la integridad de los registros y la comunicación entre los componentes.

### Seguridad de la aplicación

- Autenticación de usuarios.
- Contraseñas almacenadas mediante hashing.
- Control de acceso basado en roles.
- Protección de rutas.
- Validaciones en el servidor.
- Protección CSRF proporcionada por Laravel.
- Limitación de intentos de autenticación.
- Verificación del estado de las cuentas.
- Restricción de operaciones según el entorno.
- Configuración de producción con depuración deshabilitada.

### Seguridad de la infraestructura

- Comunicación cifrada mediante HTTPS.
- Certificado digital Let's Encrypt.
- Redirección de HTTP a HTTPS.
- Renovación automatizada del certificado mediante Certbot.
- Administración remota mediante SSH.
- Autenticación SSH mediante claves.
- Reglas de acceso mediante Security Groups.
- Restricción de permisos sobre archivos de configuración.
- Protección de credenciales y variables de entorno.

### Protección de información sensible

El repositorio no debe contener:

- Contraseñas.
- Archivos .env de producción.
- Claves privadas SSH.
- Credenciales de AWS.
- Respaldos de bases de datos con información sensible.
- Información clínica o personal real.

### Respaldos

Se implementó un procedimiento de respaldo manual que contempla:

- Exportación de la base de datos mediante mysqldump.
- Identificación de respaldos mediante fecha y hora.
- Respaldo de la configuración del entorno.
- Almacenamiento con permisos restringidos.
- Transferencia segura de respaldos mediante SCP.
- Conservación de copias fuera del servidor.

La restauración integral de respaldos y la automatización periódica forman parte de las actividades pendientes de validación y mejora.

### Consideraciones normativas

El diseño considera como referencias los requerimientos documentados para el proyecto, incluyendo:

- Ley N.º 19.628 sobre protección de la vida privada.
- Ley N.º 21.663, Ley Marco de Ciberseguridad.
- Referencias sanitarias aplicables al contexto farmacéutico.
- Orientaciones del Instituto de Salud Pública de Chile.

Estas referencias se utilizan con fines académicos y no implican una certificación formal de cumplimiento normativo.

---

## Instalación local

### Requisitos

- Git.
- Docker Desktop.
- WSL2 con Ubuntu, para equipos Windows.
- Composer para la instalación inicial.
- Visual Studio Code o un editor equivalente.

### 1. Clonar el repositorio

```bash
git clone https://github.com/Pvmeela/FarmaControl-INACAP.git
cd FarmaControl-INACAP
```

### 2. Configurar las variables de entorno

```bash
cp .env.example .env
```

Configurar las variables necesarias para el entorno local.

Ejemplo de conexión:

```env
APP_NAME=FarmaControl
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8080
APP_PORT=8080

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=DEFINIR_PASSWORD_LOCAL
```

Las credenciales deben ser definidas localmente y no deben publicarse en GitHub.

### 3. Instalar las dependencias PHP

```bash
composer install
```

Este comando requiere disponer de PHP y Composer compatibles con las dependencias del proyecto.

### 4. Iniciar los contenedores

Con Docker Desktop en ejecución:

```bash
docker compose up -d
```

### 5. Generar la clave de aplicación

Únicamente para una instalación nueva:

```bash
docker compose exec laravel.test php artisan key:generate
```

### 6. Ejecutar las migraciones

```bash
docker compose exec laravel.test php artisan migrate
```

### 7. Instalar las dependencias frontend

```bash
docker compose exec laravel.test npm install
```

### 8. Compilar los recursos frontend

```bash
docker compose exec laravel.test npm run build
```

### 9. Limpiar la caché

```bash
docker compose exec laravel.test php artisan optimize:clear
```

### 10. Acceder al sistema

Abrir en el navegador:

http://localhost:8080

La instalación requiere configurar los usuarios, roles y datos iniciales correspondientes al entorno académico.

Las credenciales de acceso deben ser proporcionadas mediante un canal privado.

### Comandos útiles

| Comando | Descripción |
|---|---|
| docker compose up -d | Iniciar los contenedores. |
| docker compose down | Detener los contenedores. |
| docker compose ps | Consultar el estado de los contenedores. |
| ./vendor/bin/sail artisan migrate:status | Consultar las migraciones. |
| ./vendor/bin/sail artisan route:list | Consultar las rutas. |
| ./vendor/bin/sail artisan optimize:clear | Limpiar la caché. |
| ./vendor/bin/sail npm run build | Compilar el frontend. |
| ./vendor/bin/sail artisan test | Ejecutar las pruebas disponibles. |
| git status | Consultar el estado del repositorio. |
| git fetch origin | Consultar actualizaciones remotas. |

> [!WARNING]
> No ejecutar migrate:fresh ni eliminar los volúmenes de Docker en entornos que contengan información que deba conservarse.

---

## Pruebas y verificaciones

Durante el desarrollo se han realizado verificaciones funcionales y técnicas en los entornos local y desplegado.

### Verificaciones funcionales

- Inicio y cierre de sesión.
- Protección de rutas.
- Acceso al panel principal.
- Registro y edición de medicamentos.
- Activación y desactivación de registros.
- Registro de lotes.
- Control de existencias.
- Inventario por ubicaciones.
- Transferencias internas.
- Integración de ventas con inventario.
- Integración de dispensaciones con inventario.
- Validaciones de disponibilidad de stock.

### Verificaciones técnicas

- Ejecución de contenedores Docker.
- Conexión con MySQL.
- Consulta del estado de las migraciones.
- Compilación de recursos frontend.
- Verificación de rutas de Laravel.
- Sincronización del repositorio GitHub.
- Verificación del servicio Apache.
- Verificación del servicio MySQL.
- Comprobación de resolución DNS.
- Comprobación de acceso HTTPS.
- Verificación del certificado digital.
- Redirección de HTTP a HTTPS.
- Prueba de renovación del certificado mediante Certbot.
- Verificación de memoria y almacenamiento.
- Comprobación de respaldos SQL.
- Descarga segura de respaldos.

Estas verificaciones no reemplazan un proceso completo de pruebas de aceptación, rendimiento, seguridad y recuperación ante fallos.

---

## Estado del proyecto

| Funcionalidad | Estado |
|---|---|
| Configuración del entorno de desarrollo | Implementado |
| Autenticación | Implementado |
| Roles y permisos | Implementado |
| Panel principal | Implementado |
| Separación de entornos farmacéuticos | Implementado |
| Gestión de medicamentos | Implementado |
| Gestión de lotes | Implementado |
| Movimientos de inventario | Implementado |
| Inventario por ubicaciones | Implementado |
| Transferencias internas | Implementado |
| Criterio FEFO | Implementado |
| Gestión de pacientes | Implementado |
| Registro de alergias | Implementado |
| Gestión de recetas | Implementado |
| Control de saldo de recetas | Implementado |
| Gestión de ventas | Implementado |
| Gestión de dispensaciones | Implementado |
| Integración de ventas con inventario | Implementado |
| Integración de dispensaciones con inventario | Implementado |
| Programas de salud | Implementado |
| Canastas de medicamentos | Implementado |
| Comprobantes PDF | Implementado |
| Administración de usuarios | Implementado |
| Control de medicamentos regulados | Implementación parcial |
| Alertas de stock y vencimientos | Implementado, sujeto a validación |
| Órdenes de compra y abastecimiento | Pendiente de integración |
| Reposición de medicamentos | Pendiente de integración |
| Ajustes y diferencias de inventario | Pendiente de integración |
| Carro de paro | Pendiente de integración |
| Carro unidosis | Pendiente de integración |
| Reportes consolidados PDF y Excel | Pendiente de integración |
| Código automático de pacientes | Mejora pendiente |
| Código de receta en comprobantes de venta | Mejora pendiente |
| Coberturas y descuentos simulados | Pendiente de validación e implementación |
| Despliegue en AWS EC2 | Implementado |
| Dirección IP elástica | Implementado |
| Dominio público | Implementado |
| Certificado TLS | Implementado |
| Respaldos manuales | Implementado |
| Pruebas de restauración | Pendiente |
| Pruebas de carga y rendimiento | Pendiente |
| Pruebas integrales de aceptación | En proceso |

El estado refleja los avances conocidos e integrados al repositorio principal al momento de actualizar esta documentación.

---

## Metodología de desarrollo

El proyecto se desarrolla mediante un enfoque iterativo e incremental, considerando prácticas de gestión ágil.

### Actividades principales

- Levantamiento de necesidades.
- Identificación de requerimientos funcionales y no funcionales.
- Elaboración de historias de usuario.
- Priorización de funcionalidades.
- Definición del producto mínimo viable.
- Diseño de la arquitectura.
- Modelamiento de la base de datos.
- Implementación incremental de módulos.
- Pruebas funcionales.
- Integración de componentes.
- Despliegue en infraestructura cloud.
- Documentación y mejora continua.

La priorización de requerimientos considera la técnica MoSCoW y los criterios INVEST para las historias de usuario.

### Control de versiones

Git y GitHub permiten mantener un historial de cambios y facilitar el trabajo colaborativo.

El flujo de trabajo considera:

- Rama principal main.
- Ramas independientes para funcionalidades y correcciones.
- Commits descriptivos.
- Revisión de cambios.
- Integración de funcionalidades.
- Verificación antes del despliegue.

Repositorio:

https://github.com/Pvmeela/FarmaControl-INACAP

---

## Contexto académico

| Información | Detalle |
|---|---|
| Institución | INACAP |
| Sede | Temuco |
| Carrera | Analista Programador |
| Asignatura | Proyecto Integrado |
| Año | 2026 |
| Nombre del software | FarmaControl |
| Tipo de proyecto | Sistema web integrado |
| Área de aplicación | Gestión farmacéutica |
| Modalidad | Simulación académica |
| Cliente académico | Dirección de Carrera INACAP |

El desarrollo se basa en los requerimientos documentados para el Sistema Web Integrado de Gestión para Farmacia Privada y Asistencial (CESFAM).

---

## Resultados del proyecto

FarmaControl ha permitido integrar progresivamente los procesos de gestión farmacéutica en una plataforma web centralizada.

Entre los principales resultados se encuentran:

- Implementación de una aplicación web funcional.
- Diferenciación de procesos privados y asistenciales.
- Centralización de información farmacéutica.
- Control de inventario mediante lotes y ubicaciones.
- Integración de ventas y dispensaciones con existencias.
- Incorporación de mecanismos de trazabilidad.
- Gestión de acceso mediante roles.
- Despliegue en infraestructura cloud.
- Acceso mediante dominio público y HTTPS.
- Optimización de recursos del servidor.
- Incorporación de procedimientos de respaldo.

El proyecto continúa en proceso de integración, corrección y validación de sus funcionalidades finales.

---

<div align="center">

## FarmaControl

**Proyecto Integrado · Analista Programador · INACAP 2026**

Tecnología aplicada a la gestión farmacéutica y al aprendizaje académico.

[Acceder al sistema](https://farmacontrol-inacap.duckdns.org/) · [Repositorio GitHub](https://github.com/Pvmeela/FarmaControl-INACAP)

**Uso exclusivamente académico.**

*Sistema de simulación sin validez legal, comercial, tributaria ni sanitaria.*

</div>
