-- MySQL Workbench Forward Engineering

SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0;
SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;
SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

-- -----------------------------------------------------
-- Schema user
-- -----------------------------------------------------

-- -----------------------------------------------------
-- Schema user
-- -----------------------------------------------------
CREATE SCHEMA IF NOT EXISTS `user` DEFAULT CHARACTER SET utf8 ;
USE `user` ;

-- -----------------------------------------------------
-- Table `user`.`usuario`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `user`.`usuario` (
  `idestudiantes` INT NOT NULL,
  `rol_usuario` VARCHAR(45) NULL,
  `nombre_usuario` VARCHAR(255) NULL,
  `rude_usuarios` INT NULL,
  `numero_carnet_usuario` INT NULL,
  `contrasena` VARCHAR(255) NULL,
  `fecha_registro_usuario` DATE NULL,
  `direccion_usuario` VARCHAR(100) NULL,
  PRIMARY KEY (`idestudiantes`))
ENGINE = InnoDB;


SET SQL_MODE=@OLD_SQL_MODE;
SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;
SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS;
