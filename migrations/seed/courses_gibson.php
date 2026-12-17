<?php
/**
 * Seed content — courses taught by Gibson (robotics, IoT, embedded).
 */

declare(strict_types=1);

return [

// =====================================================================
[
    'slug' => 'iot-systems-esp32',
    'title' => 'IoT Systems with the ESP32',
    'subtitle' => 'From a sensor on a breadboard to readings on a live dashboard — built to survive power cuts and patchy networks.',
    'instructor' => 'gibson', 'category' => 'robotics-iot', 'level' => 'beginner',
    'weeks' => 8, 'hours' => 7, 'pricing' => 'one_off', 'price' => 650000, 'early' => 560000, 'instalments' => 2,
    'every' => 8, 'seats' => 20, 'motif' => 'circuit', 'featured' => 1, 'order' => 4,
    'tools' => 'ESP32, Arduino framework, C++, MQTT, Node-RED, DHT22, soil moisture sensors',
    'summary' => 'A hands-on course that takes you through the four layers of a working IoT system — device, transport, ingestion and interface — by building a soil and climate monitor for a farm plot.',
    'description' => '<p>A reading on a serial monitor is not a system. In this course you build all four layers that make one: a battery-aware ESP32 sensor node, reliable transport over Wi-Fi and MQTT, an ingestion service that stores and validates readings, and a dashboard a farm manager can read in twenty seconds.</p><p>The project is a soil moisture and climate monitor for a smallholder plot, designed for real field conditions: intermittent power, networks that drop for hours, sensors that drift. A component kit list (about UGX 180,000, sold separately by local suppliers) is shared before the intake starts.</p>',
    'outcomes' => [
        'Program the ESP32 in C++ with the Arduino framework',
        'Wire and calibrate common sensors correctly',
        'Publish readings over MQTT with buffering for offline periods',
        'Store and validate telemetry and detect silent devices',
        'Build a dashboard that drives decisions, not just charts',
        'Design for power, enclosure and field conditions',
    ],
    'requirements' => ['A laptop with a USB port', 'The component kit (list provided)', 'No electronics experience required'],
    'audience' => ['Engineering students', 'Developers curious about hardware', 'Agritech and facilities teams'],
    'capstone' => 'Design, build and document a connected monitoring system for a real site — a farm plot, a water tank, a server room or a cold store — with buffering, alerts and a dashboard.',
    'live' => ['day' => 6, 'time' => '10:00', 'minutes' => 120],
    'modules' => [
        ['title' => 'Meet the ESP32', 'summary' => 'Tooling, GPIO and your first circuit.', 'items' => [
            ['lesson', 'Four layers, not one', 15, true, '<p>Every IoT deployment has four layers that can each sink the project: the <strong>device</strong> (sensor, power, enclosure, firmware), the <strong>transport</strong>, the <strong>ingestion</strong> service and the <strong>interface</strong>. Teams often spend most of their effort on the first and fail at the fourth. In this course we sketch the dashboard in week one and let it drive the hardware choices.</p>'],
            ['lesson', 'Toolchain and blinking with purpose', 30, false, '<p>Install the Arduino IDE (or PlatformIO in VS Code), add the ESP32 board package and flash the classic LED blink. Then change it: blink twice when Wi-Fi connects, once a second when it is searching. Status LEDs are your first debugging interface in the field.</p>'],
            ['lesson', 'GPIO, pull-ups and reading a button', 30, false, '<p>Learn why a floating input reads noise, how internal pull-ups fix it, and how to debounce a button in software. Every later sensor builds on these ideas.</p>'],
            ['assignment', 'Status light controller', 'Build a circuit with a button and two LEDs that shows three device states (booting, connected, error) and toggles a "maintenance mode" with a long press. Submit a short video and your code.', 'link,file', 9],
        ]],
        ['title' => 'Sensors and measurement', 'summary' => 'Reading the world accurately.', 'items' => [
            ['lesson', 'Temperature and humidity with the DHT22', 30, false, '<p>Wire the DHT22 with its pull-up resistor, read it no faster than every two seconds and handle failed reads. Compare against a reference thermometer and note the offset.</p>'],
            ['lesson', 'Soil moisture and calibration', 35, false, '<p>Capacitive soil sensors return raw values that mean nothing until calibrated. Measure dry air and a glass of water, map between them, then check against hand-feel tests in real soil from Wakiso and Mukono.</p>'],
            ['lesson', 'Noise, drift and sampling intervals', 25, false, '<p>Average several readings, reject impossible values and timestamp at the device. Choose the sampling interval from the decision it supports: soil moisture changes over hours, not seconds.</p>'],
            ['assignment', 'Calibrated sensor node', 'Build a node that reads temperature, humidity and soil moisture, applies calibration, and prints clean JSON every five minutes. Include your calibration table.', 'file,text', 23],
        ]],
        ['title' => 'Connectivity that survives Uganda', 'summary' => 'Wi-Fi, MQTT and buffering.', 'items' => [
            ['lesson', 'Wi-Fi, reconnection and time', 30, false, '<p>Connect to Wi-Fi with exponential back-off, sync time over NTP and never block the main loop waiting for a network that may not come back for six hours.</p>'],
            ['lesson', 'MQTT topics and payloads', 30, false, '<p>Design a topic hierarchy (<code>farm/plot-3/node-07/telemetry</code>), publish compact JSON with QoS 1 and use a last-will message so the server knows when a node disappears.</p>'],
            ['lesson', 'Buffering offline readings', 30, false, '<p>Store readings in flash while offline and replay them in order when the connection returns, marking them as late so the dashboard can show gaps honestly.</p>'],
        ]],
        ['title' => 'Ingestion, dashboards and alerts', 'summary' => 'From readings to decisions.', 'items' => [
            ['lesson', 'Storing and validating telemetry', 30, false, '<p>Use Node-RED to subscribe, validate and write readings to a database. Reject out-of-range values and record device health: last seen, battery voltage, signal strength.</p>'],
            ['lesson', 'A dashboard for a twenty-second glance', 25, false, '<p>Show each plot\'s current state against its threshold, the trend since yesterday, and any silent devices at the top. A farm manager should know what to do on Monday after one look.</p>'],
            ['lesson', 'Power, enclosures and deployment', 25, false, '<p>Deep sleep, solar charging, IP-rated enclosures and cable glands. Most field failures are water, heat and ants, not code.</p>'],
            ['assignment', 'Capstone: a connected monitoring system', 'Design, build and document a monitoring system for a real site (farm plot, water tank, server room or cold store). It must buffer offline readings, raise an alert on a threshold, flag silent devices and present a dashboard. Submit photos, a video walkthrough, code and a one-page deployment note.', 'link,file,text', 54, true],
        ]],
    ],
],

// =====================================================================
[
    'slug' => 'robotics-embedded-control',
    'title' => 'Robotics & Embedded Control',
    'subtitle' => 'Motors, sensors and feedback loops — build a line-following, obstacle-aware robot and understand every line of its firmware.',
    'instructor' => 'gibson', 'category' => 'robotics-iot', 'level' => 'intermediate',
    'weeks' => 10, 'hours' => 8, 'pricing' => 'one_off', 'price' => 900000, 'early' => 780000, 'instalments' => 2,
    'every' => 10, 'seats' => 16, 'motif' => 'arm', 'featured' => 0, 'order' => 5,
    'tools' => 'ESP32, C++, motor drivers, encoders, ultrasonic and IR sensors, PID control',
    'summary' => 'An intermediate robotics course on the fundamentals that every robot shares: driving motors, reading encoders, fusing sensors and closing the loop with PID control.',
    'description' => '<p>Robots fail in the gap between the code and the physics. This course closes that gap. You will drive DC motors through an H-bridge, measure wheel speed with encoders, tune a PID controller until the robot drives straight on a rough floor, and combine infrared and ultrasonic sensing to follow a line and stop before obstacles.</p><p>Labs run as hybrid sessions: online theory in the week, Saturday build sessions at the Gravensoft lab in Kampala for those who can attend, with recorded walkthroughs for those who cannot.</p>',
    'outcomes' => [
        'Drive DC and servo motors safely with proper power design',
        'Measure motion with encoders and compute speed',
        'Tune PID controllers methodically',
        'Fuse readings from several sensors',
        'Structure firmware as a non-blocking state machine',
        'Debug hardware with a multimeter and serial telemetry',
    ],
    'requirements' => ['Completion of IoT Systems with the ESP32, or equivalent experience', 'Robot chassis kit (list provided)', 'Basic C or C++'],
    'audience' => ['Engineering students and graduates', 'Makers ready for control theory', 'Technical teachers building robotics clubs'],
    'capstone' => 'Build a robot that completes a mapped course: follow a line, avoid an obstacle, return to the start and report its run over Wi-Fi.',
    'live' => ['day' => 6, 'time' => '09:30', 'minutes' => 150],
    'modules' => [
        ['title' => 'Power and motors', 'summary' => 'Moving safely.', 'items' => [
            ['lesson', 'Power budgets and why robots brown out', 25, true, '<p>Motors draw large currents when they start, pulling down the supply and resetting the microcontroller. Separate the logic and motor supplies, add bulk capacitance and measure the actual current before trusting a battery.</p>'],
            ['lesson', 'H-bridges and PWM speed control', 30, false, '<p>An H-bridge lets a small signal reverse a motor. PWM sets its speed. Wire a TB6612 driver, sweep the duty cycle and record the speed at which each motor actually starts moving.</p>'],
            ['lesson', 'Servos for steering and grippers', 20, false, '<p>Servos take a position, not a speed. Learn the pulse widths, the jitter caused by a shared supply and how to move smoothly instead of snapping.</p>'],
            ['assignment', 'Motor characterisation', 'Measure and chart PWM duty against wheel speed for both motors. Write a short note on the dead zone and the difference between the two motors.', 'file,text', 9],
        ]],
        ['title' => 'Sensing motion and the world', 'summary' => 'Encoders, IR and ultrasonic.', 'items' => [
            ['lesson', 'Encoders and interrupts', 35, false, '<p>Count encoder pulses in an interrupt handler, keep the handler tiny and compute speed in the main loop over a fixed window.</p>'],
            ['lesson', 'Line sensing with an IR array', 30, false, '<p>Calibrate each sensor on the track surface and the line, then compute a weighted position from -1 to 1. That number becomes the error your controller works on.</p>'],
            ['lesson', 'Ultrasonic ranging and filtering', 25, false, '<p>Ultrasonic sensors return occasional nonsense. Use a median filter and a time-out, and never let a slow reading block the control loop.</p>'],
        ]],
        ['title' => 'Closing the loop', 'summary' => 'PID control, properly tuned.', 'items' => [
            ['lesson', 'P, I and D in plain language', 30, false, '<p>Proportional reacts to the error now, integral to the error that has built up, derivative to how fast it is changing. Start with P only, add D to calm oscillation, and add I last if a steady offset remains.</p>'],
            ['lesson', 'Tuning methodically with telemetry', 35, false, '<p>Stream error and output over serial or Wi-Fi, plot them and change one gain at a time. Write down every run. Tuning by feel wastes days.</p>'],
            ['assignment', 'Drive straight, follow a line', 'Tune a speed controller so the robot drives straight for three metres within 5 cm, then a line follower that completes the practice track. Submit plots of your tuning runs and a video.', 'link,file', 41],
        ]],
        ['title' => 'Behaviour and the capstone', 'summary' => 'State machines and the final run.', 'items' => [
            ['lesson', 'Firmware as a state machine', 30, false, '<p>Model behaviour as states — follow, avoid, search, return — with clear transitions. Non-blocking code keeps sensors, control and communication running together.</p>'],
            ['lesson', 'Reporting runs over Wi-Fi', 20, false, '<p>Send a compact run log — time per segment, obstacles seen, final position — to a simple web page so every attempt can be compared.</p>'],
            ['assignment', 'Capstone: the mapped course', 'Build a robot that follows the line, detects and avoids an obstacle, returns to the start and reports its run over Wi-Fi. Submit a video of three consecutive runs, the code and a design note explaining your control choices.', 'link,file,text', 68, true],
        ]],
    ],
],

];
