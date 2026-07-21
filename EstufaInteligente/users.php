<?php
if (!defined('PROTECTED_ACCESS')) die('Acesso direto não permitido');
//Este ficheiro retorna um array de utilizadores e as respetivas passwords encriptadas
return [
	'admin' => [
		'password' => '$2y$10$eHkZchJMWnq69op1so6kpOQoueHwjzqmOlHdPrnxcO89U6xOgXnQK', // hash da senha de admin para todos os previlegios: 123456789
		'role' => 'admin' 
	],
	'operador' => [
		'password' => '$2y$10$yj1xCHrRyXfvF/WdfBn9buUYGFmDINPWRAeiNRiarySjPiR.ah/my', //hash da senha de operador para tecnico de monitoramento: 12345
		'role' => 'operador'
	],
    'joao' => [
		'password' => '$2y$10$VLLDPfu6mRNIbY.OdQxXpO8baYUo.o.gPVmJFWSxwR.7g1bQwKgzy', // hash da senha de joao para visitante apenas visualização: 123
		'role' => 'visitante'
	],
];
?>