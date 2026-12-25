<?php
namespace pocketmine\command\defaults;

use pocketmine\command\CommandSender;
use pocketmine\utils\TextFormat;
use pocketmine\command\defaults\VanillaCommand;

class ExtractPharCommand extends VanillaCommand{

	public function __construct($name){
		parent::__construct(
			$name,
			"Extracts the source code from a Phar file",
			"/extractphar <Phar file path> [destination directory]",
			["extract"]
		);
		$this->setPermission("pocketmine.command.extractphar");
	}

	public function execute(CommandSender $sender, $commandLabel, array $args){
		if(!$this->testPermission($sender)){
			return false;
		}

		if(count($args) === 0){
			$sender->sendMessage(TextFormat::RED . "Usage: ".$this->usageMessage);
			return true;
		}
		
		if(!isset($args[0]) or !file_exists($args[0])){
			$sender->sendMessage(TextFormat::RED . "Phar file not found: {$args[0]}");
			return false;
		}
		
		$pharFileName = basename($args[0], '.phar');
		
		if(isset($args[1])){
			$customPath = rtrim($args[1], DIRECTORY_SEPARATOR);
			
			if(substr($customPath, 0, 1) === DIRECTORY_SEPARATOR || preg_match('/^[a-zA-Z]:/', $customPath)){
				$folderPath = $customPath . DIRECTORY_SEPARATOR . $pharFileName;
			}else{
				$folderPath = $sender->getServer()->getDataPath() . $customPath . DIRECTORY_SEPARATOR . $pharFileName;
			}
		}else{
			$folderPath = $sender->getServer()->getPluginPath() . DIRECTORY_SEPARATOR . "Workbench/@API-Code@" . DIRECTORY_SEPARATOR . $pharFileName;
		}
		
		if(file_exists($folderPath)){
			$sender->sendMessage("Destination already exists, overwriting...");
		}else{
			if(!@mkdir($folderPath, 0755, true)){
				$sender->sendMessage("Failed to create destination directory: {$folderPath}");
				return false;
			}
		}
		
		$pharPath = "phar://{$args[0]}";

		try{
			$fileCount = 0;
			foreach(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($pharPath)) as $fInfo){
				$path = $fInfo->getPathname();
				$relativePath = str_replace($pharPath, "", $path);
				$destinationPath = $folderPath . $relativePath;
				
				@mkdir(dirname($destinationPath), 0755, true);
				
				if(file_put_contents($destinationPath, file_get_contents($path)) !== false){
					$fileCount++;
					//$sender->sendMessage("Extracting: {$relativePath}");
				}else{
					$sender->sendMessage("Failed to extract: {$relativePath}");
				}
			}
			$sender->sendMessage("Extracted {$fileCount} saved on {$folderPath}");
		}catch(\Exception $e){
			$sender->sendMessage("Error extracting Phar: " . $e->getMessage());
			return false;
		}
		
		return true;
	}
}